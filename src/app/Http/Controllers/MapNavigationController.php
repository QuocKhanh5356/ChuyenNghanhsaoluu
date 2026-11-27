<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MapNavigationController extends Controller
{
    public function address(Request $request): JsonResponse
    {
        $data = $request->validate($this->coordinateRules());
        $payload = $this->provider('locate', ['json' => json_encode([
            'locations' => [$this->location($data['lat'], $data['lng'])],
            'costing' => 'motor_scooter', 'verbose' => true,
        ])], 86400);
        $point = $payload['waypoints'][0] ?? null;
        abort_unless($payload['code'] === 'Ok' && is_array($point) && is_numeric($point['distance'] ?? null)
            && $point['distance'] <= 150, 404, 'Chưa tìm thấy đường xe máy gần vị trí này.');
        $name = is_string($point['name'] ?? null) ? trim(mb_substr($point['name'], 0, 250)) : '';

        return response()->json(['data' => [
            'label' => $name !== '' ? ($point['distance'] > 30 ? 'Gần '.$name : $name) : 'Đường/hẻm chưa có tên trên bản đồ',
            'street' => $name, 'approximate' => true, 'source' => 'OpenStreetMap / Valhalla',
        ]]);
    }

    public function route(Request $request): JsonResponse
    {
        $data = $request->validate(array_merge($this->coordinateRules('from_'), $this->coordinateRules('to_')));
        $payload = $this->provider('route', ['json' => json_encode([
            'locations' => [$this->location($data['from_lat'], $data['from_lng']), $this->location($data['to_lat'], $data['to_lng'])],
            'costing' => 'motor_scooter',
            'costing_options' => ['motor_scooter' => ['top_speed' => 50, 'use_highways' => 0, 'use_tolls' => 0, 'use_living_streets' => 0.7]],
            'format' => 'osrm', 'shape_format' => 'geojson', 'units' => 'kilometers', 'alternates' => 1,
        ])], 300);
        abort_if(in_array($payload['code'], ['NoRoute', 'NoSegment'], true), 404, 'Không tìm được đường xe máy nối hai vị trí này. Hãy chọn điểm gần đường giao thông.');
        $route = $payload['routes'][0] ?? null;
        abort_unless($payload['code'] === 'Ok' && is_array($route), 503, 'Dữ liệu tuyến đường chưa hợp lệ.');
        $waypoints = $payload['waypoints'] ?? [];
        abort_unless(is_array($waypoints), 503, 'Dữ liệu vị trí bám đường chưa hợp lệ.');
        $primary = $this->routeData($route, $waypoints);
        $alternatives = [];
        foreach (array_slice($payload['routes'], 1, 1) as $candidate) {
            if (! is_array($candidate)) {
                continue;
            }
            try {
                $alternative = $this->routeData($candidate, $waypoints);
                $line = $alternative['geometry']['coordinates'];
                if ($line !== $primary['geometry']['coordinates']
                    && $this->distanceToPoint($line[0], $data['from_lat'], $data['from_lng']) <= 150
                    && $this->distanceToPoint($line[count($line) - 1], $data['to_lat'], $data['to_lng']) <= 150) {
                    $alternatives[] = $alternative;
                }
            } catch (HttpException $exception) {
                continue;
            }
        }

        return response()->json(['data' => array_merge($primary, ['alternatives' => $alternatives])]);
    }

    private function routeData(array $route, array $waypoints): array
    {
        abort_unless($this->nonNegativeNumber($route['distance'] ?? null) && $this->nonNegativeNumber($route['duration'] ?? null)
            && ($route['geometry']['type'] ?? null) === 'LineString', 503, 'Dữ liệu tuyến đường chưa hợp lệ.');
        $line = $route['geometry']['coordinates'] ?? [];
        abort_unless(is_array($line) && count($line) >= 2 && count($line) <= 15000, 503, 'Dữ liệu tuyến đường chưa hợp lệ.');
        foreach ($line as $point) {
            abort_unless($this->validPoint($point), 503, 'Dữ liệu tuyến đường chưa hợp lệ.');
        }
        abort_unless(count($waypoints) === 2, 503, 'Thiếu vị trí bám đường của tuyến xe máy.');
        foreach ($waypoints as $point) {
            abort_unless($this->nonNegativeNumber($point['distance'] ?? null), 503, 'Dữ liệu vị trí bám đường chưa hợp lệ.');
            abort_if($point['distance'] > 150, 404, 'Điểm chọn cách đường xe máy quá xa. Hãy chọn vị trí gần lối vào hẻm hơn.');
        }
        $steps = [];
        foreach (($route['legs'] ?? []) as $leg) {
            foreach (($leg['steps'] ?? []) as $step) {
                $maneuver = $step['maneuver'] ?? [];
                if (! $this->validPoint($maneuver['location'] ?? null) || ! $this->nonNegativeNumber($step['distance'] ?? null)) {
                    continue;
                }
                $steps[] = [
                    'type' => (string) ($maneuver['type'] ?? 'continue'),
                    'modifier' => (string) ($maneuver['modifier'] ?? 'straight'),
                    'exit' => is_numeric($maneuver['exit'] ?? null) ? (int) $maneuver['exit'] : null,
                    'name' => is_string($step['name'] ?? null) ? mb_substr($step['name'], 0, 250) : '',
                    'distance' => (float) $step['distance'], 'location' => $maneuver['location'],
                ];
            }
        }

        return [
            'geometry' => ['type' => 'LineString', 'coordinates' => $line],
            'distance' => (float) $route['distance'], 'duration' => (float) $route['duration'],
            'steps' => array_slice($steps, 0, 500), 'profile' => 'motor_scooter', 'source' => 'OpenStreetMap / Valhalla',
            'snap_distances' => ['origin' => (float) $waypoints[0]['distance'], 'destination' => (float) $waypoints[1]['distance']],
        ];
    }

    private function distanceToPoint(array $point, mixed $lat, mixed $lng): float
    {
        $latitude = deg2rad((float) $lat);
        $otherLatitude = deg2rad((float) $point[1]);
        $angle = sin(($otherLatitude - $latitude) / 2) ** 2
            + cos($latitude) * cos($otherLatitude) * sin(deg2rad((float) $point[0] - (float) $lng) / 2) ** 2;

        return 6371000 * 2 * asin(min(1, sqrt($angle)));
    }

    private function coordinateRules(string $prefix = ''): array
    {
        return [$prefix.'lat' => ['required', 'numeric', 'between:-90,90'], $prefix.'lng' => ['required', 'numeric', 'between:-180,180']];
    }

    private function location(mixed $lat, mixed $lng): array
    {
        return ['lat' => round((float) $lat, 6), 'lon' => round((float) $lng, 6), 'search_cutoff' => 150];
    }

    private function nonNegativeNumber(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value) && $value >= 0;
    }

    private function validPoint(mixed $point): bool
    {
        return is_array($point) && count($point) === 2 && is_numeric($point[0] ?? null) && is_numeric($point[1] ?? null)
            && abs((float) $point[0]) <= 180 && abs((float) $point[1]) <= 90;
    }

    private function provider(string $path, array $query, int $ttl): array
    {
        $base = rtrim(config('services.map_navigation.url'), '/');
        $key = 'map-navigation:'.hash('sha256', $base.$path.json_encode($query));
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }
        try {
            return Cache::lock('map-navigation:provider-lock', 20)->block(15, function () use ($base, $key, $path, $query, $ttl): array {
                if (is_array($cached = Cache::get($key))) {
                    return $cached;
                }
                $wait = (float) Cache::get('map-navigation:next-request', 0) - microtime(true);
                if ($wait > 0) {
                    usleep((int) (min($wait, 1.1) * 1000000));
                }
                Cache::put('map-navigation:next-request', microtime(true) + 1.1, 30);
                $response = Http::acceptJson()->withUserAgent('StartMap/1.0 ('.config('app.url').')')
                    ->withHeaders(['X-Client-Id' => config('services.map_navigation.client_id')])
                    ->connectTimeout(4)->timeout(12)->get($base.'/'.$path, $query);
                $payload = $response->json();
                abort_if(! $response->successful() && in_array($payload['error_code'] ?? null, [170, 171, 172, 442, 443], true), 404, 'Chưa tìm được đường xe máy gần hai vị trí đã chọn.');
                if ($response->successful() && $path === 'locate' && is_array($payload) && array_is_list($payload)) {
                    $candidates = [];
                    foreach (($payload[0]['edges'] ?? []) as $edge) {
                        if (! $this->nonNegativeNumber($edge['distance'] ?? null)) {
                            continue;
                        }
                        $names = $edge['edge_info']['names'] ?? [];
                        $candidates[] = ['name' => is_string($names[0] ?? null) ? $names[0] : '', 'distance' => (float) $edge['distance']];
                    }
                    usort($candidates, fn (array $a, array $b): int => $a['distance'] <=> $b['distance']);
                    $payload = ['code' => 'Ok', 'waypoints' => $candidates];
                }
                abort_unless(is_array($payload) && is_string($payload['code'] ?? null)
                    && ($response->successful() || in_array($payload['code'], ['NoRoute', 'NoSegment'], true)), 503, 'Dịch vụ bản đồ đang bận. Vui lòng thử lại.');
                if ($payload['code'] === 'Ok') {
                    Cache::put($key, $payload, $ttl);
                }

                return $payload;
            });
        } catch (ConnectionException|LockTimeoutException $exception) {
            abort(503, 'Chưa kết nối được dịch vụ bản đồ. Vui lòng thử lại.');
        }
    }
}
