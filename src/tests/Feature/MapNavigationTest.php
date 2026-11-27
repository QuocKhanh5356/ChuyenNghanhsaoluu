<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MapNavigationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'services.map_navigation.url' => 'https://valhalla1.openstreetmap.de', 'services.map_navigation.client_id' => 'startmap-test']);
        Cache::store('array')->flush();
        Http::preventStrayRequests();
    }

    private function routeQuery(): array
    {
        return ['from_lat' => 9.934, 'from_lng' => 106.345, 'to_lat' => 9.9285, 'to_lng' => 106.3329];
    }

    private function routePayload(): array
    {
        return ['code' => 'Ok', 'waypoints' => [['distance' => 8], ['distance' => 12]], 'routes' => [[
            'distance' => 1350, 'duration' => 280,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[106.345, 9.934], [106.3329, 9.9285]]],
            'legs' => [['steps' => [
                ['name' => 'Đường Nguyễn Đáng', 'distance' => 600, 'maneuver' => ['type' => 'depart', 'modifier' => 'straight', 'location' => [106.345, 9.934]]],
                ['name' => 'Hẻm 12', 'distance' => 750, 'maneuver' => ['type' => 'turn', 'modifier' => 'right', 'location' => [106.34, 9.93]]],
                ['name' => '', 'distance' => 0, 'maneuver' => ['type' => 'arrive', 'location' => [106.3329, 9.9285]]],
            ]]],
        ]]];
    }

    private function locatePayload(string $name, float $distance): array
    {
        return [['edges' => [['distance' => $distance, 'edge_info' => ['names' => [$name]]]]]];
    }

    public function test_address_returns_readable_street_and_reuses_cached_lookup(): void
    {
        Http::fake(['valhalla1.openstreetmap.de/*' => Http::response($this->locatePayload('Hẻm 12 Nguyễn Đáng', 8))]);
        $url = '/api/map/address?lat=9.934&lng=106.345';
        $this->getJson($url)->assertOk()->assertJsonPath('data.label', 'Hẻm 12 Nguyễn Đáng');
        $this->getJson($url)->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(function ($request): bool {
            $query = json_decode($request['json'], true);

            return $query['locations'][0]['lat'] === 9.934 && $query['locations'][0]['lon'] === 106.345
                && $query['locations'][0]['search_cutoff'] === 150 && $query['costing'] === 'motor_scooter'
                && $request->header('X-Client-Id')[0] === 'startmap-test';
        });
    }

    public function test_unnamed_road_uses_honest_label_and_never_invents_address(): void
    {
        Http::fake(['*' => Http::response($this->locatePayload('', 4))]);
        $this->getJson('/api/map/address?lat=9.934&lng=106.345')->assertOk()
            ->assertJsonPath('data.label', 'Đường/hẻm chưa có tên trên bản đồ');
    }

    public function test_distant_street_is_marked_as_nearby_instead_of_exact_address(): void
    {
        Http::fake(['*' => Http::response($this->locatePayload('Đường Nguyễn Đáng', 90))]);
        $this->getJson('/api/map/address?lat=9.934&lng=106.345')->assertOk()->assertJsonPath('data.label', 'Gần Đường Nguyễn Đáng');
    }

    public function test_no_nearby_street_returns_not_found(): void
    {
        Http::fake(['*' => Http::response(['code' => 'NoSegment'], 400)]);
        $this->getJson('/api/map/address?lat=9.934&lng=106.345')->assertNotFound();
    }

    public function test_invalid_coordinates_never_reach_provider(): void
    {
        $this->getJson('/api/map/address?lat=91&lng=106.345')->assertUnprocessable()->assertJsonValidationErrors('lat');
        $this->getJson('/api/map/route?'.http_build_query(array_merge($this->routeQuery(), ['to_lng' => 181])))
            ->assertUnprocessable()->assertJsonValidationErrors('to_lng');
        Http::assertNothingSent();
    }

    public function test_route_returns_geometry_distance_duration_and_maneuvers(): void
    {
        Http::fake(['*' => Http::response($this->routePayload())]);
        $url = '/api/map/route?'.http_build_query($this->routeQuery());
        $this->getJson($url)->assertOk()->assertJsonPath('data.profile', 'motor_scooter')
            ->assertJsonPath('data.distance', 1350)->assertJsonPath('data.duration', 280)
            ->assertJsonPath('data.geometry.type', 'LineString')->assertJsonCount(3, 'data.steps')
            ->assertJsonPath('data.steps.1.name', 'Hẻm 12')->assertJsonPath('data.steps.1.modifier', 'right');
        $this->getJson($url)->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(function ($request): bool {
            $query = json_decode($request['json'], true);

            return $query['costing'] === 'motor_scooter' && $query['shape_format'] === 'geojson'
                && $query['alternates'] === 1
                && $query['locations'][0]['search_cutoff'] === 150 && $query['locations'][1]['search_cutoff'] === 150
                && $query['costing_options']['motor_scooter']['use_highways'] === 0;
        });
    }

    public function test_disconnected_locations_do_not_return_fake_straight_line(): void
    {
        Http::fake(['*' => Http::response(['code' => 'NoRoute'], 400)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertNotFound()->assertJsonMissingPath('data.geometry');
    }

    public function test_invalid_provider_geometry_is_rejected(): void
    {
        $payload = $this->routePayload();
        $payload['routes'][0]['geometry']['coordinates'][0] = [999, 999];
        Http::fake(['*' => Http::response($payload)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertStatus(503);
    }

    public function test_provider_connection_failure_is_handled(): void
    {
        Http::fake(fn () => throw new ConnectionException('Unavailable'));
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertStatus(503)
            ->assertJsonMissingPath('data.geometry');
    }

    public function test_point_is_not_pulled_to_a_road_more_than_150_meters_away(): void
    {
        $payload = $this->routePayload();
        $payload['waypoints'][1]['distance'] = 151;
        Http::fake(['*' => Http::response($payload)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertNotFound()->assertJsonMissingPath('data.geometry');
    }

    public function test_valhalla_no_scooter_edges_error_is_not_fallback_to_car_route(): void
    {
        Http::fake(['*' => Http::response(['error_code' => 171, 'error' => 'No suitable edges near location'], 400)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertNotFound()->assertJsonMissingPath('data.geometry');
        Http::assertSentCount(1);
    }

    public function test_alternative_route_has_its_own_geometry_and_directions(): void
    {
        $payload = $this->routePayload();
        $alternative = $payload['routes'][0];
        $alternative['distance'] = 1650;
        $alternative['duration'] = 340;
        $alternative['geometry']['coordinates'] = [[106.345, 9.934], [106.34, 9.935], [106.3329, 9.9285]];
        $alternative['legs'][0]['steps'][1]['name'] = 'Hẻm thay thế';
        $payload['routes'][] = $alternative;
        Http::fake(['*' => Http::response($payload)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertOk()
            ->assertJsonCount(1, 'data.alternatives')->assertJsonPath('data.alternatives.0.distance', 1650)
            ->assertJsonPath('data.alternatives.0.steps.1.name', 'Hẻm thay thế')->assertJsonPath('data.alternatives.0.profile', 'motor_scooter');
    }

    public function test_single_route_does_not_invent_an_alternative(): void
    {
        Http::fake(['*' => Http::response($this->routePayload())]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertOk()->assertJsonCount(0, 'data.alternatives');
    }

    public function test_duplicate_alternative_is_removed(): void
    {
        $payload = $this->routePayload();
        $payload['routes'][] = $payload['routes'][0];
        Http::fake(['*' => Http::response($payload)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertOk()->assertJsonCount(0, 'data.alternatives');
    }

    public function test_invalid_alternative_does_not_hide_valid_primary(): void
    {
        $payload = $this->routePayload();
        $alternative = $payload['routes'][0];
        $alternative['geometry']['coordinates'][0] = [999, 999];
        $payload['routes'][] = $alternative;
        Http::fake(['*' => Http::response($payload)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertOk()->assertJsonCount(0, 'data.alternatives');
    }

    public function test_alternative_starting_far_from_selected_point_is_removed(): void
    {
        $payload = $this->routePayload();
        $alternative = $payload['routes'][0];
        $alternative['geometry']['coordinates'][0] = [106.33, 9.90];
        $payload['routes'][] = $alternative;
        Http::fake(['*' => Http::response($payload)]);
        $this->getJson('/api/map/route?'.http_build_query($this->routeQuery()))->assertOk()->assertJsonCount(0, 'data.alternatives');
    }
}
