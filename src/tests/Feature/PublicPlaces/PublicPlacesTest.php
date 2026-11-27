<?php

namespace Tests\Feature\PublicPlaces;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Support\TraVinhArea;
use Database\Seeders\CategorySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PublicPlacesTest extends PublicPlacesTestCase
{
    public function test_verified_supplement_is_available_in_list_and_detail_without_internal_notes(): void
    {
        $place = $this->place(['thong_tin_bo_sung' => [
            'phone' => '0939716849', 'checked_on' => '2026-11-25',
            'price' => ['amount' => 250000, 'currency' => 'VND', 'unit' => 'night', 'source_url' => 'https://example.com/price'],
            'external_rating' => ['score' => 4.5, 'scale' => 5, 'count' => 23, 'source_name' => 'Nguồn kiểm thử', 'source_url' => 'https://example.com/votes'],
            'internal_notes' => 'Không công khai ghi chú',
        ]]);
        $this->getJson('/api/places')->assertOk()->assertJsonPath('data.0.verified_details.phone', '0939716849')
            ->assertJsonPath('data.0.verified_details.external_rating.score', 4.5)->assertDontSee('Không công khai ghi chú');
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertJsonPath('data.verified_details.price.amount', 250000)
            ->assertDontSee('internal_notes');
    }

    private User $owner;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->category = Category::create(['name' => 'ATM', 'slug' => 'atm', 'is_active' => true]);
    }

    private function place(array $changes = []): Place
    {
        return Place::forceCreate(array_merge([
            'name' => 'ATM công khai', 'address' => 'Đường thử nghiệm 01, Trà Vinh',
            'description' => 'Mô tả từ database', 'category_id' => $this->category->id,
            'submitted_by' => $this->owner->id, 'latitude' => 9.934, 'longitude' => 106.345,
            'status' => 'approved', 'is_public' => true,
        ], $changes));
    }

    public function test_guest_can_read_only_approved_public_non_deleted_places_in_active_categories(): void
    {
        $visible = $this->place();
        $this->place(['status' => 'pending', 'is_public' => false]);
        $this->place(['status' => 'rejected', 'is_public' => false, 'rejection_reason' => 'Sai địa chỉ']);
        $this->place(['is_public' => false]);
        $this->place(['deleted_at' => now()]);
        $inactive = Category::create(['name' => 'Ẩn', 'slug' => 'an', 'is_active' => false]);
        $this->place(['category_id' => $inactive->id]);
        $this->getJson('/api/places')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)->assertJsonPath('meta.total', 1);
    }

    public function test_status_filter_from_client_cannot_expand_public_visibility(): void
    {
        $visible = $this->place();
        $this->place(['status' => 'pending', 'is_public' => false]);
        $this->getJson('/api/places?status=pending&is_public=0&with_trashed=1')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->id);
    }

    public function test_pending_place_is_hidden_even_if_legacy_data_has_public_flag_enabled(): void
    {
        // SQLite fixture deliberately permits this inconsistent state to test the API's independent guard.
        $this->place(['status' => 'pending', 'is_public' => true]);
        $this->getJson('/api/places')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_detail_uses_an_allowlist_and_returns_database_description(): void
    {
        $place = $this->place(['reviewed_by' => $this->owner->id, 'rejection_reason' => 'Ghi chú nội bộ']);
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertExactJson(['data' => [
            'id' => $place->id, 'name' => $place->name, 'address' => $place->address,
            'review_summary' => ['count' => 0, 'average' => null],
            'latitude' => 9.934, 'longitude' => 106.345, 'description' => 'Mô tả từ database', 'images' => [], 'source_url' => null,
            'category' => ['id' => $this->category->id, 'name' => 'ATM', 'slug' => 'atm', 'icon_url' => null],
        ]]);
    }

    public function test_list_does_not_expose_account_or_moderation_fields(): void
    {
        $this->place(['reviewed_by' => $this->owner->id, 'rejection_reason' => 'Ghi chú nội bộ']);
        $json = $this->getJson('/api/places')->assertOk()->json('data.0');
        $this->assertEqualsCanonicalizing(['id', 'name', 'address', 'latitude', 'longitude', 'category', 'thumbnail', 'review_summary'], array_keys($json));
        $this->assertNull($json['thumbnail']);
    }

    public function test_list_returns_the_first_actual_image_as_thumbnail_without_private_file_paths(): void
    {
        $place = $this->place();
        $image = $place->images()->create(['path' => $place->id.'/'.Str::uuid().'.jpg', 'mime_type' => 'image/jpeg', 'size' => 100, 'sort_order' => 0]);
        $this->getJson('/api/places')->assertOk()->assertJsonPath('data.0.thumbnail', '/place-images/'.$image->id)
            ->assertDontSee($image->path);
    }

    public function test_all_non_public_details_are_404_even_for_admin(): void
    {
        $records = [
            $this->place(['status' => 'pending', 'is_public' => false]),
            $this->place(['status' => 'rejected', 'is_public' => false, 'rejection_reason' => 'Sai']),
            $this->place(['is_public' => false]),
            $this->place(['deleted_at' => now()]),
        ];
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ($records as $record) {
            $this->get('/api/places/'.$record->id)->assertNotFound()->assertJsonStructure(['message']);
            $this->actingAs($admin, 'web')->getJson('/api/places/'.$record->id)->assertNotFound();
        }
    }

    public function test_inactive_category_also_hides_detail(): void
    {
        $place = $this->place();
        $this->category->update(['is_active' => false]);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
    }

    public function test_unknown_and_non_numeric_detail_identifiers_return_404(): void
    {
        foreach (['999999', 'abc', '0', '-1'] as $id) {
            $this->getJson('/api/places/'.$id)->assertNotFound();
        }
    }

    public function test_search_matches_name_or_address_without_leaking_pending_matches(): void
    {
        $named = $this->place(['name' => 'ATM Alpha', 'address' => 'Một địa chỉ']);
        $addressed = $this->place(['name' => 'Điểm Beta', 'address' => 'Đường Alpha']);
        $this->place(['name' => 'Khác', 'address' => 'Đường Beta']);
        $this->place(['name' => 'Alpha bí mật', 'status' => 'pending', 'is_public' => false]);
        $this->getJson('/api/places?q=Alpha')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $named->id)->assertJsonPath('data.1.id', $addressed->id);
    }

    public function test_category_and_keyword_filters_are_combined(): void
    {
        $other = Category::create(['name' => 'Trạm xăng', 'slug' => 'tram-xang']);
        $wanted = $this->place(['name' => 'Alpha ATM']);
        $this->place(['name' => 'Alpha khác', 'category_id' => $other->id]);
        $this->place(['name' => 'Beta ATM']);
        $this->getJson('/api/places?category=atm&q=Alpha')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $wanted->id);
        $this->getJson('/api/places?category=khong-co')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/places?category=0')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_like_wildcards_are_treated_as_literal_characters(): void
    {
        $percent = $this->place(['name' => 'Giảm 100%']);
        $underscore = $this->place(['name' => 'Điểm_A']);
        $bang = $this->place(['name' => 'Điểm!B']);
        $this->place(['name' => 'Địa điểm khác']);
        foreach (['%' => $percent, '_' => $underscore, '!' => $bang] as $query => $wanted) {
            $this->getJson('/api/places?'.http_build_query(['q' => $query]))->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $wanted->id);
        }
    }

    public function test_sql_like_search_text_cannot_change_query_constraints(): void
    {
        $this->place();
        $this->place(['status' => 'pending', 'is_public' => false]);
        $this->getJson('/api/places?'.http_build_query(['q' => "' OR 1=1 --"]))
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_pagination_is_stable_and_keeps_filters(): void
    {
        $ids = [];
        for ($i = 1; $i <= 5; $i++) {
            $ids[] = $this->place(['name' => 'Điểm '.$i])->id;
        }
        $page1 = $this->getJson('/api/places?category=atm&per_page=2&page=1')->assertOk()
            ->assertJsonPath('meta.total', 5)->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.from', 1)->assertJsonPath('meta.to', 2);
        $page2 = $this->getJson('/api/places?category=atm&per_page=2&page=2')->assertOk()
            ->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.from', 3)->assertJsonPath('meta.to', 4);
        $this->assertSame([$ids[0], $ids[1]], array_column($page1->json('data'), 'id'));
        $this->assertSame([$ids[2], $ids[3]], array_column($page2->json('data'), 'id'));
        $this->assertStringContainsString('category=atm', $page2->json('links.next'));
    }

    public function test_empty_or_out_of_range_page_has_no_fake_results(): void
    {
        $this->getJson('/api/places')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
        $this->place();
        $this->getJson('/api/places?page=999')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_invalid_filters_and_unbounded_page_sizes_are_rejected(): void
    {
        foreach ([['q' => ['bad']], ['q' => str_repeat('a', 201)], ['category' => ['atm']],
            ['category' => '../admin'], ['per_page' => 0], ['per_page' => 51], ['page' => -1], ['page' => 100001]] as $query) {
            $this->getJson('/api/places?'.http_build_query($query))->assertUnprocessable();
        }
    }

    public function test_category_relation_is_eager_loaded(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->place();
        }
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson('/api/places')->assertOk()->assertJsonCount(12, 'data');
        $this->assertLessThanOrEqual(6, count(DB::getQueryLog()));
        DB::disableQueryLog();
    }

    public function test_public_api_has_no_write_route(): void
    {
        $this->postJson('/api/places', ['name' => 'Không được ghi'])->assertStatus(405);
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_categories_endpoint_still_hides_inactive_categories(): void
    {
        Category::create(['name' => 'Ẩn', 'slug' => 'an', 'is_active' => false]);
        $this->getJson('/api/categories')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'atm');
    }

    public function test_city_boundary_filters_before_pagination_and_hides_outside_detail(): void
    {
        $outside = $this->place(['latitude' => 10.77, 'longitude' => 106.7]);
        $corner = $this->place(['latitude' => 9.887, 'longitude' => 106.302]);
        $inside = $this->place();

        $this->getJson('/api/places?per_page=1')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $inside->id);
        $this->getJson('/api/places/'.$outside->id)->assertNotFound();
        $this->getJson('/api/places/'.$corner->id)->assertNotFound();
        $this->assertDatabaseCount('dia_diem', 3);
    }

    public function test_ward_geometry_contains_center_and_boundary_but_not_bounding_box_corner(): void
    {
        $this->assertTrue(TraVinhArea::contains(9.934, 106.345));
        $this->assertFalse(TraVinhArea::contains(9.887, 106.302));
        [$longitude, $latitude] = TraVinhArea::features('tra-vinh')[0]['geometry']['coordinates'][0][0][0];
        $this->assertTrue(TraVinhArea::contains($latitude, $longitude, 'tra-vinh'));
    }

    public function test_each_new_ward_filters_places_before_pagination_and_keeps_region_in_links(): void
    {
        $locations = [
            'tra-vinh' => [9.914354, 106.335136],
            'hoa-thuan' => [9.938722, 106.358278],
            'nguyet-hoa' => [9.925447, 106.301644],
            'long-duc' => [9.968893, 106.338797],
        ];
        $ids = [];
        foreach ($locations as $region => [$latitude, $longitude]) {
            $ids[$region] = $this->place(['latitude' => $latitude, 'longitude' => $longitude])->id;
        }
        $this->place(['latitude' => 10.77, 'longitude' => 106.7]);

        foreach ($ids as $region => $id) {
            $response = $this->getJson('/api/places?'.http_build_query(['region' => $region, 'category' => 'atm', 'per_page' => 1]))
                ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
            $this->assertStringContainsString('region='.$region, $response->json('links.first'));
        }
        $this->getJson('/api/places?region=all')->assertOk()->assertJsonPath('meta.total', 4);
        $this->getJson('/api/places?region=unknown')->assertUnprocessable()->assertJsonValidationErrors('region');
    }

    public function test_category_rename_preserves_ids_and_customized_names(): void
    {
        $rental = Category::create(['name' => 'Dịch vụ công cộng', 'slug' => 'dich-vu-cong-cong', 'is_active' => true]);
        $parking = Category::create(['name' => 'Điểm uống nước', 'slug' => 'diem-uong-nuoc', 'is_active' => true]);
        $pharmacy = Category::create(['name' => 'Nhà thuốc', 'slug' => 'nha-thuoc', 'is_active' => false]);
        $migration = require database_path('migrations/2026_11_16_000000_rename_utility_category_labels.php');

        $migration->up();

        $this->assertDatabaseHas('loai_tien_ich', ['id' => $rental->id, 'name' => 'Cho thuê ô tô', 'slug' => 'dich-vu-cong-cong']);
        $this->assertDatabaseHas('loai_tien_ich', ['id' => $parking->id, 'name' => 'Bãi đỗ xe']);
        $this->assertDatabaseHas('loai_tien_ich', ['id' => $pharmacy->id, 'name' => 'Hiệu thuốc', 'is_active' => false]);
        $parking->update(['name' => 'Bãi đỗ xe đã chỉnh sửa']);
        $migration->up();
        $this->assertSame('Bãi đỗ xe đã chỉnh sửa', $parking->fresh()->name);
    }

    public function test_car_wash_merge_preserves_places_including_trash_and_does_not_recreate_old_category(): void
    {
        $source = Category::create(['name' => 'Điểm sửa xe', 'slug' => 'diem-sua-xe', 'is_active' => true]);
        $target = Category::create(['name' => 'Rửa xe ô tô', 'slug' => 'rua-xe-o-to', 'is_active' => true]);
        $place = $this->place(['category_id' => $source->id]);
        $trashed = $this->place(['category_id' => $source->id, 'is_public' => false]);
        $trashed->delete();
        $migration = require database_path('migrations/2026_11_16_000000_rename_utility_category_labels.php');

        $migration->up();
        $this->seed(CategorySeeder::class);

        $this->assertDatabaseMissing('loai_tien_ich', ['slug' => 'diem-sua-xe']);
        $this->assertDatabaseHas('dia_diem', ['id' => $place->id, 'category_id' => $target->id, 'is_public' => true, 'status' => 'approved']);
        $this->assertSoftDeleted('dia_diem', ['id' => $trashed->id, 'category_id' => $target->id]);
        $this->assertDatabaseCount('dia_diem', 2);
        $this->assertDatabaseCount('loai_tien_ich', 9);
        $this->getJson('/api/places?category=rua-xe-o-to')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $place->id);
    }

    public function test_car_wash_rename_keeps_source_id_when_target_does_not_exist(): void
    {
        $source = Category::create(['name' => 'Điểm sửa xe', 'slug' => 'diem-sua-xe', 'is_active' => false]);
        $place = $this->place(['category_id' => $source->id]);
        $migration = require database_path('migrations/2026_11_16_000000_rename_utility_category_labels.php');

        $migration->up();

        $this->assertDatabaseHas('loai_tien_ich', ['id' => $source->id, 'slug' => 'rua-xe-o-to', 'name' => 'Rửa xe ô tô', 'is_active' => false]);
        $this->assertDatabaseHas('dia_diem', ['id' => $place->id, 'category_id' => $source->id]);
    }

    public function test_seed_demo_requires_existing_active_admin(): void
    {
        $this->artisan('app:seed-demo-places')->assertFailed();
        $this->artisan('app:seed-demo-places', ['--admin-email' => $this->owner->email])->assertFailed();
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_seed_demo_is_idempotent_and_never_republishes_hidden_or_deleted_samples(): void
    {
        $this->seed(CategorySeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $options = ['--admin-email' => $admin->email];
        $this->artisan('app:seed-demo-places', $options)->assertSuccessful();
        $this->assertDatabaseCount('dia_diem', 6);
        $sample = Place::firstOrFail();
        $this->assertStringStartsWith('[MINH HỌA]', $sample->name);
        $sample->is_public = false;
        $sample->save();
        Place::where('id', '!=', $sample->id)->firstOrFail()->delete();
        $this->artisan('app:seed-demo-places', $options)->assertSuccessful();
        $this->assertDatabaseCount('dia_diem', 6);
        $this->assertFalse($sample->fresh()->is_public);
        $this->getJson('/api/places')->assertOk()->assertJsonPath('meta.total', 4);
    }
}
