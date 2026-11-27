<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;

class AdminManagementTest extends AdminTestCase
{
    public function test_admin_can_update_and_clear_hotline_without_losing_other_details(): void
    {
        $place = $this->point(['thong_tin_bo_sung' => ['phone' => '0901234567', 'phone_source' => 'https://example.com', 'checked_on' => '2026-11-28']]);
        $this->actingAs($this->admin)->get(route('admin.places.edit', $place))->assertOk()->assertSee('0901234567');
        $this->put(route('admin.places.update', $place), $this->pointData(['revision' => $this->version($place), 'phone' => '+84 939 099 488']))->assertRedirect();
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertJsonPath('data.verified_details.phone', '+84 939 099 488');
        $this->assertSame('2026-11-28', $place->fresh()->thong_tin_bo_sung['checked_on']);
        $this->assertArrayNotHasKey('phone_source', $place->fresh()->thong_tin_bo_sung);
        $this->put(route('admin.places.update', $place), $this->pointData(['revision' => $this->version($place), 'phone' => '']))->assertRedirect();
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertJsonPath('data.verified_details.phone', '');
    }

    public function test_admin_hotline_rejects_invalid_phone(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin)->putJson(route('admin.places.update', $place), $this->pointData(['revision' => $this->version($place), 'phone' => 'not-a-phone']))->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->assertNull($place->fresh()->thong_tin_bo_sung);
    }

    public function test_service_status_switch_hides_and_restores_places_without_changing_their_publication(): void
    {
        $place = $this->point();
        $url = route('admin.categories.status', $this->category);
        $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertOk()
            ->assertSee(route('admin.categories.destroy', $this->category), false)->assertSee('data-service-status', false);
        $response = $this->patchJson($url, ['revision' => $this->version($this->category), 'is_active' => false]);
        $response->assertOk()->assertJsonPath('is_active', false);
        $this->getJson('/api/categories')->assertJsonCount(0, 'data');
        $this->getJson('/api/places')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
        $this->assertTrue($place->fresh()->is_public);
        $this->patchJson($url, ['revision' => $response->json('revision'), 'is_active' => true])->assertOk()->assertJsonPath('is_active', true);
        $this->getJson('/api/places')->assertJsonPath('meta.total', 1);
        $this->assertSame(1, $this->category->places()->count());
    }

    public function test_service_status_switch_requires_admin_valid_state_and_current_revision(): void
    {
        $url = route('admin.categories.status', $this->category);
        $data = ['revision' => $this->version($this->category), 'is_active' => false];
        $this->patchJson($url, $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->patchJson($url, $data)->assertForbidden();
        $this->actingAs($this->admin)->patchJson($url, ['revision' => $data['revision']])->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->patchJson($url, ['revision' => $data['revision'], 'is_active' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->category->update(['name' => 'Dịch vụ đã đổi tên']);
        $this->patchJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertTrue($this->category->fresh()->is_active);
        $this->patch($url, ['revision' => $this->version($this->category), 'is_active' => false])->assertRedirect(route('admin.categories.index'));
    }

    public function test_place_edit_remembers_previous_page_and_returns_there_only_after_success(): void
    {
        $place = $this->point();
        $previous = '/admin/categories?category_id='.$this->category->id.'&page=2#service-'.$this->category->id;
        $edit = route('admin.places.edit', $place);
        $this->actingAs($this->admin)->withHeader('referer', url($previous))->get($edit)
            ->assertOk()->assertViewHas('returnUrl', $previous)
            ->assertDontSee('Chỉ sử dụng 1 ảnh')->assertDontSee('Nhấn nút lưu ở cuối biểu mẫu');
        $this->from($edit)->put(route('admin.places.update', $place), $this->pointData([
            'revision' => $this->version($place), 'return_to' => $previous, 'name' => '',
        ]))->assertRedirect($edit)->assertSessionHasErrors('name')->assertSessionHasInput('return_to', $previous);
        $this->put(route('admin.places.update', $place), $this->pointData([
            'revision' => $this->version($place), 'return_to' => $previous,
        ]))->assertRedirect($previous)->assertSessionHas('status', 'Đã cập nhật địa điểm.');
    }

    public function test_place_save_uses_service_fallback_for_external_or_edit_page_return_urls(): void
    {
        $place = $this->point();
        $fallback = route('admin.categories.index', ['category_id' => $this->category->id]);
        $this->actingAs($this->admin);
        foreach (['https://outside.example/', '//outside.example/', '/\\outside.example/', route('admin.places.edit', $place)] as $target) {
            $this->put(route('admin.places.update', $place), $this->pointData([
                'revision' => $this->version($place), 'return_to' => $target,
            ]))->assertRedirect($fallback);
        }
    }

    public function test_create_place_preselects_the_service_and_validates_the_requested_category(): void
    {
        $this->actingAs($this->admin)->get(route('admin.places.create', ['category_id' => $this->category->id]))
            ->assertOk()->assertViewHas('place', fn ($place) => (int) $place->category_id === $this->category->id && ! $place->exists);
        $this->get(route('admin.places.create'))->assertOk()
            ->assertViewHas('place', fn ($place) => $place->category_id === null);
        $this->getJson(route('admin.places.create', ['category_id' => 999999]))->assertUnprocessable()->assertJsonValidationErrors('category_id');
        $this->getJson(route('admin.places.create', ['category_id' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('category_id');
    }

    public function test_services_page_contains_categories_and_filters_the_integrated_places_list(): void
    {
        $matching = $this->point(['name' => 'Điểm chọn dịch vụ']);
        $otherCategory = Category::create(['name' => 'Dịch vụ khác', 'slug' => 'dich-vu-khac', 'is_active' => true]);
        $other = $this->point(['name' => 'Địa điểm khác', 'category_id' => $otherCategory->id]);
        $deleted = $this->point(['name' => 'Điểm đã xóa']);
        $deleted->delete();

        $this->actingAs($this->admin)->get('/admin/categories')->assertOk()
            ->assertSee('Dịch vụ')->assertDontSee('id="managed-places"', false)
            ->assertViewHas('places', fn ($places) => $places->total() === 2)
            ->assertDontSee($matching->name)->assertDontSee($other->name)->assertDontSee($deleted->name);
        $this->get('/admin/categories?category_id='.$this->category->id)->assertOk()
            ->assertSee($matching->name)->assertDontSee($other->name);
        $this->get('/admin/categories?category_id='.$otherCategory->id.'&place_q='.urlencode('Địa điểm khác'))->assertOk()
            ->assertSee($other->name)->assertDontSee($matching->name);
        $this->getJson('/admin/categories?category_id=999999')->assertUnprocessable();
        $this->getJson('/admin/categories?places_page=0')->assertUnprocessable();
    }

    public function test_explore_omits_edit_and_delete_controls_for_all_users(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="explore-admin-routes"', false);
        $this->actingAs(User::factory()->create(), 'web')->get('/')
            ->assertOk()->assertDontSee('id="detail-admin-actions"', false);
        $this->actingAs($this->admin, 'web')->get('/')->assertOk()
            ->assertDontSee('id="explore-admin-routes"', false)
            ->assertDontSee('id="detail-admin-actions"', false)
            ->assertSee(route('admin.reviews.index'), false);
    }

    public function test_explore_action_metadata_is_admin_only_and_not_cached(): void
    {
        $place = $this->point();
        $url = '/admin/places/'.$place->id.'/explore-actions';
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'web')->getJson($url)->assertForbidden();
        $response = $this->actingAs($this->admin, 'web')->getJson($url)
            ->assertOk()->assertJsonPath('name', $place->name)
            ->assertJsonPath('revision', $this->version($place));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $place->delete();
        $this->getJson($url)->assertNotFound();
    }

    public function test_explore_delete_returns_json_and_removes_place_from_public_results(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin, 'web');
        $record = $this->getJson('/admin/places/'.$place->id.'/explore-actions')->assertOk()->json();

        $this->deleteJson('/admin/places/'.$place->id, ['revision' => $record['revision']])
            ->assertOk()->assertJsonPath('message', 'Đã chuyển địa điểm vào thùng rác. Bạn có thể khôi phục trong Quản trị → Địa điểm.');

        $this->assertSoftDeleted('dia_diem', ['id' => $place->id, 'is_public' => false]);
        $this->getJson('/api/places')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
    }

    public function test_explore_delete_rejects_stale_revision_without_removing_place(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin, 'web');
        $record = $this->getJson('/admin/places/'.$place->id.'/explore-actions')->assertOk()->json();
        $place->update(['name' => 'Thông tin đã cập nhật']);

        $this->deleteJson('/admin/places/'.$place->id, ['revision' => $record['revision']])
            ->assertUnprocessable()->assertJsonValidationErrors('revision');

        $this->assertDatabaseHas('dia_diem', ['id' => $place->id, 'deleted_at' => null, 'is_public' => true, 'name' => 'Thông tin đã cập nhật']);
    }

    public function test_guests_must_login_and_users_cannot_view_any_admin_page(): void
    {
        foreach (['/admin', '/admin/categories', '/admin/categories/create', '/admin/places', '/admin/places/create'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->actingAs(User::factory()->create(), 'web');
        foreach (['/admin', '/admin/categories', '/admin/places', '/admin/places/999/edit', '/admin/categories/999/edit'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }

    public function test_direct_write_requests_are_forbidden_for_regular_users(): void
    {
        $place = $this->point();
        $this->actingAs(User::factory()->create(), 'web');
        $this->postJson('/admin/categories', ['name' => 'Tấn công', 'slug' => 'tan-cong'])->assertForbidden();
        $this->postJson('/admin/places', $this->pointData())->assertForbidden();
        $this->putJson('/admin/places/'.$place->id, $this->pointData(['revision' => $this->version($place)]))->assertForbidden();
        $this->patchJson('/admin/places/'.$place->id.'/visibility', ['revision' => $this->version($place), 'is_public' => false])->assertForbidden();
        $this->deleteJson('/admin/places/'.$place->id, ['revision' => $this->version($place)])->assertForbidden();
        $this->deleteJson('/admin/categories/'.$this->category->id, ['revision' => $this->version($this->category)])->assertForbidden();
        $this->assertDatabaseCount('dia_diem', 1);
        $this->assertDatabaseCount('loai_tien_ich', 1);
    }

    public function test_locked_admin_cannot_modify_data_and_is_logged_out(): void
    {
        $this->admin->is_active = false;
        $this->admin->save();
        $this->actingAs($this->admin, 'web')->postJson('/admin/places', $this->pointData())->assertForbidden();
        $this->assertGuest('web');
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_admin_can_view_all_pages_and_map_form_without_visible_coordinate_fields(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin, 'web');
        $this->get('/admin')->assertRedirect(route('admin.reviews.index'));
        $this->get('/admin/reviews')->assertOk()->assertDontSee('Tổng quan')->assertDontSee('Thống kê');
        foreach (['/admin/categories', '/admin/categories/create', '/admin/categories/'.$this->category->id.'/edit', '/admin/places', '/admin/places/create', '/admin/places/'.$place->id.'/edit', '/admin/places?view=trash'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/places/create')->assertSee('id="admin-place-map"', false)
            ->assertSee('type="hidden" name="latitude"', false)->assertSee('type="hidden" name="longitude"', false)
            ->assertSee('data-page="admin-place-form"', false);
    }

    public function test_admin_can_create_vietnamese_category_with_generated_slug(): void
    {
        $this->actingAs($this->admin, 'web')->post('/admin/categories', ['name' => 'Điểm sạc mới', 'slug' => '', 'is_active' => true])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('loai_tien_ich', ['name' => 'Điểm sạc mới', 'slug' => 'diem-sac-moi', 'is_active' => 1]);
    }

    public function test_duplicate_slug_and_invalid_category_fields_are_rejected(): void
    {
        $this->actingAs($this->admin, 'web')->postJson('/admin/categories', ['name' => 'Trùng', 'slug' => 'tram-xang', 'is_active' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->postJson('/admin/categories', ['name' => '', 'slug' => '../wrong', 'is_active' => 'bad'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'slug', 'is_active']);
        $this->assertDatabaseCount('loai_tien_ich', 1);
    }

    public function test_category_update_can_keep_its_own_slug_and_change_name(): void
    {
        $this->actingAs($this->admin, 'web')->put('/admin/categories/'.$this->category->id, [
            'name' => 'Trạm xăng đã sửa', 'slug' => 'tram-xang', 'is_active' => true, 'revision' => $this->version($this->category),
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Trạm xăng đã sửa', $this->category->fresh()->name);
    }

    public function test_disabling_a_category_hides_its_points_from_public_list_and_detail(): void
    {
        $place = $this->point();
        $this->getJson('/api/places')->assertJsonPath('meta.total', 1);
        $this->actingAs($this->admin, 'web')->put('/admin/categories/'.$this->category->id, [
            'name' => 'Trạm xăng', 'slug' => 'tram-xang', 'is_active' => false, 'revision' => $this->version($this->category),
        ])->assertRedirect();
        $this->getJson('/api/places')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
        $this->assertTrue($place->fresh()->is_public);
    }

    public function test_used_category_cannot_be_deleted_even_when_point_is_soft_deleted(): void
    {
        $place = $this->point();
        $place->delete();
        $this->actingAs($this->admin, 'web')->deleteJson('/admin/categories/'.$this->category->id, ['revision' => $this->version($this->category)])
            ->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->assertDatabaseHas('loai_tien_ich', ['id' => $this->category->id]);
    }

    public function test_unused_category_can_be_deleted_with_correct_version(): void
    {
        $this->actingAs($this->admin, 'web')->delete('/admin/categories/'.$this->category->id, ['revision' => $this->version($this->category)])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('loai_tien_ich', ['id' => $this->category->id]);
    }

    public function test_category_index_renders_version_independent_of_related_count_attribute(): void
    {
        $this->actingAs($this->admin, 'web')->get('/admin/categories')->assertOk()
            ->assertSee('value="'.$this->version($this->category).'"', false);
    }

    public function test_admin_creation_is_visible_via_the_real_public_api(): void
    {
        $this->actingAs($this->admin, 'web')->post('/admin/places', $this->pointData())->assertRedirect();
        $place = Place::sole();
        $this->assertSame('approved', $place->status);
        $this->assertSame($this->admin->id, $place->submitted_by);
        $this->assertSame($this->admin->id, $place->reviewed_by);
        $this->assertTrue($place->is_public);
        $this->getJson('/api/places')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $place->id);
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertJsonPath('data.description', 'Mô tả cập nhật');
    }

    public function test_new_place_defaults_to_hidden_when_checkbox_is_omitted(): void
    {
        $data = $this->pointData();
        unset($data['is_public']);
        $this->actingAs($this->admin, 'web')->post('/admin/places', $data)->assertRedirect();
        $this->assertFalse(Place::sole()->is_public);
        $this->getJson('/api/places')->assertJsonPath('meta.total', 0);
    }

    public function test_invalid_or_missing_map_position_is_rejected_by_backend(): void
    {
        $this->actingAs($this->admin, 'web');
        foreach ([['latitude' => null, 'longitude' => null], ['latitude' => 91], ['longitude' => 181], ['latitude' => 'not-a-number']] as $changes) {
            $this->postJson('/admin/places', $this->pointData($changes))->assertUnprocessable();
        }
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_place_fields_and_control_fields_are_validated(): void
    {
        $this->actingAs($this->admin, 'web')->postJson('/admin/places', $this->pointData([
            'name' => '', 'address' => '', 'category_id' => 999999, 'description' => str_repeat('a', 5001),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['name', 'address', 'category_id', 'description']);
        foreach (['status', 'submitted_by', 'reviewed_by', 'reviewed_at', 'rejection_reason'] as $field) {
            $this->postJson('/admin/places', $this->pointData([$field => 'forged']))
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_inactive_category_can_hold_hidden_points_but_cannot_publish_them(): void
    {
        $this->category->is_active = false;
        $this->category->save();
        $this->actingAs($this->admin, 'web')->postJson('/admin/places', $this->pointData())
            ->assertUnprocessable()->assertJsonValidationErrors('is_public');
        $this->post('/admin/places', $this->pointData(['is_public' => false]))->assertRedirect();
        $this->assertDatabaseCount('dia_diem', 1);
        $this->getJson('/api/places')->assertJsonPath('meta.total', 0);
    }

    public function test_editing_a_place_updates_details_without_changing_ownership(): void
    {
        $owner = User::factory()->create();
        $place = $this->point(['submitted_by' => $owner->id]);
        $this->actingAs($this->admin, 'web')->put('/admin/places/'.$place->id, $this->pointData([
            'name' => 'Địa điểm đã sửa', 'revision' => $this->version($place),
        ]))->assertRedirect(route('admin.categories.index', ['category_id' => $place->category_id]));
        $this->assertSame($owner->id, $place->fresh()->submitted_by);
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertJsonPath('data.name', 'Địa điểm đã sửa');
    }

    public function test_edit_does_not_approve_or_publish_a_pending_proposal(): void
    {
        $place = $this->point(['status' => 'pending', 'is_public' => false, 'reviewed_by' => null, 'reviewed_at' => null]);
        $this->actingAs($this->admin, 'web')->put('/admin/places/'.$place->id, $this->pointData([
            'is_public' => false, 'revision' => $this->version($place),
        ]))->assertRedirect();
        $this->assertSame('pending', $place->fresh()->status);
        $this->assertNull($place->fresh()->reviewed_by);
        $this->patchJson('/admin/places/'.$place->id.'/visibility', ['is_public' => true, 'revision' => $this->version($place)])
            ->assertUnprocessable()->assertJsonValidationErrors('is_public');
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
    }

    public function test_visibility_toggle_controls_public_list_and_detail(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin, 'web')->patch('/admin/places/'.$place->id.'/visibility', [
            'is_public' => false, 'revision' => $this->version($place),
        ])->assertRedirect();
        $this->getJson('/api/places')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
        $this->patch('/admin/places/'.$place->id.'/visibility', ['is_public' => true, 'revision' => $this->version($place)])->assertRedirect();
        $this->getJson('/api/places')->assertJsonPath('meta.total', 1);
    }

    public function test_place_status_button_returns_fresh_revision_and_replaces_visibility_action(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin)->get(route('admin.categories.index', ['category_id' => $place->category_id]))
            ->assertOk()->assertSee('data-place-status', false)
            ->assertDontSee('Đang công khai')->assertDontSee('Đã duyệt')->assertDontSee('>Ẩn<', false);
        $old = $this->version($place);
        $url = route('admin.places.visibility', $place);
        $response = $this->patchJson($url, ['is_public' => false, 'revision' => $old]);
        $response->assertOk()->assertJsonPath('is_public', false);
        $this->assertSame($this->version($place), $response->json('revision'));
        $this->patchJson($url, ['is_public' => true, 'revision' => $old])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->patchJson($url, ['is_public' => true, 'revision' => $response->json('revision')])->assertOk()->assertJsonPath('is_public', true);
        $this->assertSame('approved', $place->fresh()->status);
    }

    public function test_delete_is_soft_and_restore_never_automatically_republishes(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin, 'web')->delete('/admin/places/'.$place->id, ['revision' => $this->version($place)])->assertRedirect();
        $this->assertSoftDeleted('dia_diem', ['id' => $place->id]);
        $deleted = Place::withTrashed()->findOrFail($place->id);
        $this->assertFalse($deleted->is_public);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
        $this->get('/admin/places/'.$place->id.'/edit')->assertNotFound();
        $this->get('/admin/places?view=trash')->assertOk()->assertSee($place->name);
        $this->patch('/admin/places/'.$place->id.'/restore', ['revision' => $this->version($deleted)])->assertRedirect();
        $this->assertNotSoftDeleted('dia_diem', ['id' => $place->id]);
        $this->assertFalse($place->fresh()->is_public);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
    }

    public function test_restore_cannot_smuggle_publication_flag_or_restore_live_point(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin, 'web')->patchJson('/admin/places/'.$place->id.'/restore', ['revision' => $this->version($place)])
            ->assertUnprocessable();
        $place->delete();
        $deleted = Place::withTrashed()->findOrFail($place->id);
        $this->patchJson('/admin/places/'.$place->id.'/restore', ['revision' => $this->version($deleted), 'is_public' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('is_public');
    }

    public function test_stale_edit_and_visibility_cannot_overwrite_newer_changes(): void
    {
        $place = $this->point();
        $old = $this->version($place);
        $place->name = 'Tên được admin khác sửa';
        $place->save();
        $this->actingAs($this->admin, 'web')->putJson('/admin/places/'.$place->id, $this->pointData(['revision' => $old]))
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->patchJson('/admin/places/'.$place->id.'/visibility', ['revision' => $old, 'is_public' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->deleteJson('/admin/places/'.$place->id, ['revision' => $old])->assertUnprocessable();
        $this->assertSame('Tên được admin khác sửa', $place->fresh()->name);
        $this->assertTrue($place->fresh()->is_public);
    }

    public function test_stale_form_keeps_old_version_until_the_user_reloads(): void
    {
        $place = $this->point();
        $old = $this->version($place);
        $place->name = 'Tên mới từ admin khác';
        $place->save();
        $this->actingAs($this->admin, 'web')->from(route('admin.places.edit', $place))
            ->put('/admin/places/'.$place->id, $this->pointData(['revision' => $old]))->assertSessionHasErrors('revision');
        $this->get(route('admin.places.edit', $place))->assertOk()->assertSee('name="revision" value="'.$old.'"', false);
    }

    public function test_stale_category_edit_and_delete_are_rejected(): void
    {
        $old = $this->version($this->category);
        $this->category->name = 'Danh mục thay đổi';
        $this->category->save();
        $this->actingAs($this->admin, 'web')->putJson('/admin/categories/'.$this->category->id, [
            'name' => 'Ghi đè', 'slug' => 'tram-xang', 'is_active' => true, 'revision' => $old,
        ])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->deleteJson('/admin/categories/'.$this->category->id, ['revision' => $old])->assertUnprocessable();
        $this->assertSame('Danh mục thay đổi', $this->category->fresh()->name);
    }

    public function test_mutations_require_a_valid_form_version(): void
    {
        $place = $this->point();
        $this->actingAs($this->admin, 'web')->putJson('/admin/places/'.$place->id, $this->pointData())
            ->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->deleteJson('/admin/places/'.$place->id, ['revision' => 'wrong'])->assertUnprocessable();
        $this->assertNotSoftDeleted('dia_diem', ['id' => $place->id]);
    }

    public function test_filters_and_pagination_do_not_change_public_visibility_rules(): void
    {
        $visible = $this->point(['name' => 'Alpha']);
        $this->point(['name' => 'Beta', 'status' => 'pending', 'is_public' => false]);
        $this->actingAs($this->admin, 'web')->get('/admin/places?q=Alpha')->assertOk()->assertSee('Alpha')->assertDontSee('Beta');
        $this->getJson('/api/places')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $visible->id);
    }

    public function test_html_in_admin_records_is_escaped(): void
    {
        $place = $this->point(['name' => '<script>window.injected=1</script>']);
        $this->actingAs($this->admin, 'web')->get('/admin/places')->assertOk()
            ->assertDontSee('<script>window.injected=1</script>', false)
            ->assertSee('&lt;script&gt;window.injected=1&lt;/script&gt;', false);
    }

    public function test_read_only_diagnostic_matches_public_api_count(): void
    {
        $this->point();
        $this->point(['is_public' => false]);
        $this->point(['status' => 'pending', 'is_public' => false]);
        $this->artisan('app:check-public-places', ['--json' => true])
            ->expectsOutput('{"places_not_deleted":3,"publicly_visible":1,"pending":1,"approved_hidden":1,"trashed":0,"active_categories":1}')
            ->assertSuccessful();
        $this->assertDatabaseCount('dia_diem', 3);
        $this->getJson('/api/places')->assertJsonPath('meta.total', 1);
    }
}
