<?php

namespace Tests\Feature\Admin;

use App\Models\ModerationLog;
use App\Models\Place;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportMapPlacesTest extends AdminTestCase
{
    public function test_source_refresh_previews_then_backs_up_and_preserves_visibility_and_images(): void
    {
        $file = $this->dataset();
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertSuccessful();
        $place = Place::sole();
        $place->images()->create(['path' => $place->id.'/'.Str::uuid().'.jpg', 'mime_type' => 'image/jpeg', 'size' => 123, 'sort_order' => 0]);
        $this->travel(1)->days();
        $data = json_decode(file_get_contents($file), true);
        $data['places'][0]['name'] = 'Tên từ nguồn cập nhật';
        file_put_contents($file, json_encode($data));
        $arguments = $this->importArguments($file, false) + ['--refresh-source' => true];
        $this->artisan('app:import-map-places', $arguments)->assertSuccessful();
        $this->assertNotSame($data['places'][0]['name'], $place->fresh()->name);
        $this->assertSame([], Storage::disk('local')->allFiles('map-sync-backups'));
        $arguments['--apply'] = true;
        $this->artisan('app:import-map-places', $arguments)->assertSuccessful();
        $this->assertSame($data['places'][0]['name'], $place->fresh()->name);
        $this->assertTrue($place->fresh()->is_public);
        $this->assertCount(1, $place->fresh()->images);
        $backups = Storage::disk('local')->allFiles('map-sync-backups');
        $this->assertCount(1, $backups);
        $backup = json_decode(Storage::disk('local')->get($backups[0]), true);
        $this->assertSame('Trạm xăng nguồn kiểm thử', $backup['places'][0]['name']);
        $this->assertCount(1, $backup['places'][0]['images']);
    }

    public function test_source_refresh_does_not_overwrite_manual_edits_or_restore_deleted_records(): void
    {
        $file = $this->dataset();
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertSuccessful();
        $place = Place::sole();
        $this->travel(1)->minutes();
        $place->forceFill(['name' => 'Tên đã xác minh', 'is_public' => false])->save();
        $this->artisan('app:import-map-places', $this->importArguments($file) + ['--refresh-source' => true])->assertSuccessful();
        $this->assertSame('Tên đã xác minh', $place->fresh()->name);
        $this->assertFalse($place->fresh()->is_public);
        $place->delete();
        $this->artisan('app:import-map-places', $this->importArguments($file) + ['--refresh-source' => true])->assertSuccessful();
        $this->assertSoftDeleted($place);
    }

    private function dataset(array $changes = [], ?array $extra = null): string
    {
        Storage::fake('local');
        $record = array_merge([
            'category_slug' => 'tram-xang', 'name' => 'Trạm xăng nguồn kiểm thử',
            'address' => 'Phường Hòa Thuận, tỉnh Vĩnh Long', 'description' => 'Theo bản đồ, chưa khảo sát thực địa.',
            'latitude' => 9.934, 'longitude' => 106.345,
            'source_provider' => 'openstreetmap', 'source_id' => 'node/123',
            'source_url' => 'https://www.openstreetmap.org/node/123',
        ], $changes);
        $records = [$record];
        if ($extra !== null) {
            $records[] = array_merge($record, $extra);
        }
        Storage::disk('local')->put('map-import.json', json_encode(['places' => $records], JSON_THROW_ON_ERROR));

        return Storage::disk('local')->path('map-import.json');
    }

    private function importArguments(string $file, bool $apply = true): array
    {
        return ['file' => $file, '--admin-email' => $this->admin->email, '--apply' => $apply];
    }

    public function test_preview_does_not_write_and_apply_records_provenance_and_review(): void
    {
        $file = $this->dataset();
        $this->artisan('app:import-map-places', $this->importArguments($file, false))->assertSuccessful();
        $this->assertDatabaseCount('dia_diem', 0);
        $this->assertDatabaseCount('nhat_ky_duyet', 0);
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertSuccessful();
        $place = Place::sole();
        $this->assertTrue($place->is_public);
        $this->assertSame('approved', $place->status);
        $this->assertSame('node/123', $place->source_id);
        $this->assertSame($this->admin->id, $place->reviewed_by);
        $this->assertSame($place->id, ModerationLog::sole()->place_id);
        $this->getJson('/api/places/'.$place->id)->assertOk()
            ->assertJsonPath('data.source_url', 'https://www.openstreetmap.org/node/123');
    }

    public function test_reimport_does_not_overwrite_edits_or_restore_deleted_places(): void
    {
        $file = $this->dataset();
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertSuccessful();
        $place = Place::sole();
        $place->forceFill(['name' => 'Tên đã chỉnh sửa', 'is_public' => false])->save();
        $place->delete();
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertSuccessful();
        $this->assertDatabaseCount('dia_diem', 1);
        $this->assertDatabaseCount('nhat_ky_duyet', 1);
        $this->assertSame('Tên đã chỉnh sửa', $place->fresh()->name);
        $this->assertFalse($place->fresh()->is_public);
        $this->assertSoftDeleted($place);
    }

    public function test_nearby_existing_place_is_not_duplicated(): void
    {
        $place = $this->point();
        $file = $this->dataset();
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertSuccessful();
        $this->assertDatabaseCount('dia_diem', 1);
        $this->assertNull($place->fresh()->source_id);
    }

    public function test_entire_batch_is_rejected_if_one_coordinate_is_outside_scope(): void
    {
        $file = $this->dataset([], ['source_id' => 'node/456', 'latitude' => 10.8]);
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertFailed();
        $this->assertDatabaseCount('dia_diem', 0);
        $this->assertDatabaseCount('nhat_ky_duyet', 0);
    }

    public function test_missing_source_or_inactive_category_is_rejected(): void
    {
        $file = $this->dataset(['source_url' => 'javascript:alert(1)']);
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertFailed();
        $file = $this->dataset();
        $this->category->update(['is_active' => false]);
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertFailed();
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_import_requires_an_active_admin(): void
    {
        $file = $this->dataset();
        $this->admin->forceFill(['is_active' => false])->save();
        $this->artisan('app:import-map-places', $this->importArguments($file))->assertFailed();
        $this->assertDatabaseCount('dia_diem', 0);
    }
}
