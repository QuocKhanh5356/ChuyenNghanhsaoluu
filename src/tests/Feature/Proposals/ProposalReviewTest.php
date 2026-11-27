<?php

namespace Tests\Feature\Proposals;

use App\Models\User;
use App\Services\AdminPlaceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProposalReviewTest extends ProposalTestCase
{
    public function test_direct_admin_places_are_excluded_but_reviewed_user_contributions_remain(): void
    {
        $userPlace = $this->proposal();
        $userPlace->forceFill(['status' => 'approved', 'reviewed_at' => now(), 'reviewed_by' => $this->admin->id])->save();
        $adminPlace = $this->proposal();
        $adminPlace->forceFill(['submitted_by' => $this->admin->id, 'status' => 'approved', 'reviewed_at' => now()])->save();

        $this->actingAs($this->admin)->get('/admin/reviews?status=approved')->assertOk()
            ->assertViewHas('places', fn ($places) => $places->pluck('id')->all() === [$userPlace->id])
            ->assertViewHas('counts', fn ($counts) => $counts['approved'] === 1 && $counts['all'] === 1);
        $this->get('/admin/reviews?status=all')->assertOk()
            ->assertViewHas('places', fn ($places) => $places->pluck('id')->all() === [$userPlace->id]);
        $this->assertDatabaseHas('dia_diem', ['id' => $adminPlace->id, 'status' => 'approved']);
    }

    public function test_oldest_sort_and_selected_page_use_the_same_order(): void
    {
        $ids = [];
        for ($i = 0; $i < 10; $i++) {
            $place = $this->proposal();
            $place->forceFill(['created_at' => now()->subMinutes(20 - $i)])->save();
            $ids[] = $place->id;
        }
        $this->actingAs($this->admin)->get('/admin/reviews?sort=oldest')->assertOk()
            ->assertViewHas('places', fn ($places) => $places->pluck('id')->all() === array_slice($ids, 0, 8));
        $this->get('/admin/reviews?sort=oldest&selected='.$ids[8])->assertOk()
            ->assertViewHas('places', fn ($places) => $places->currentPage() === 2 && $places->pluck('id')->all() === array_slice($ids, 8));
        $this->getJson('/admin/reviews?sort=invalid')->assertUnprocessable();
    }

    public function test_oldest_sort_is_preserved_when_advancing_after_review(): void
    {
        $first = $this->proposal();
        $second = $this->proposal();
        $this->actingAs($this->admin)->post('/admin/reviews/'.$first->id, $this->decision($first, [
            'workspace' => 1, 'review_status' => 'pending', 'sort' => 'oldest',
        ]))->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.reviews.index', ['sort' => 'oldest', 'status' => 'pending', 'selected' => $second->id]));
    }

    public function test_pending_and_approved_lists_use_fifteen_local_calendar_days_and_newest_first(): void
    {
        $this->travelTo(Carbon::parse('2026-11-26 12:00:00', 'Asia/Ho_Chi_Minh'));
        $boundary = $this->proposal();
        $boundary->forceFill(['created_at' => Carbon::parse('2026-11-12 00:00:00', 'Asia/Ho_Chi_Minh')->utc()])->save();
        $old = $this->proposal();
        $old->forceFill(['created_at' => Carbon::parse('2026-11-11 23:59:59', 'Asia/Ho_Chi_Minh')->utc()])->save();
        $newest = $this->proposal();
        $newest->forceFill(['created_at' => now()->subHour()])->save();
        $oldApproval = $this->proposal();
        $oldApproval->forceFill(['status' => 'approved', 'reviewed_at' => now()->subDays(20)])->save();
        $recentApproval = $this->proposal();
        $recentApproval->forceFill(['status' => 'approved', 'created_at' => now()->subDays(40), 'reviewed_at' => now()->subMinutes(20)])->save();
        $olderApproval = $this->proposal();
        $olderApproval->forceFill(['status' => 'approved', 'reviewed_at' => now()->subDays(2)])->save();
        $this->actingAs($this->admin)->get('/admin/reviews')->assertOk()
            ->assertViewHas('places', fn ($places) => $places->pluck('id')->all() === [$newest->id, $boundary->id])
            ->assertViewHas('counts', fn ($counts) => $counts['pending'] === 2 && $counts['approved'] === 2 && $counts['all'] === 6);
        $this->get('/admin/reviews?status=approved')->assertOk()
            ->assertViewHas('places', fn ($places) => $places->pluck('id')->all() === [$recentApproval->id, $olderApproval->id])
            ->assertDontSee('Lịch sử xử lý')->assertDontSee('cp-review-state is-approved', false);
        $this->get('/admin/reviews?status=all')->assertViewHas('places', fn ($places) => $places->total() === 6);
    }

    public function test_rejected_contribution_can_be_soft_deleted_with_permission_state_and_version_checks(): void
    {
        $place = $this->proposal();
        $url = route('admin.reviews.destroy', $place);
        $this->deleteJson($url, ['revision' => $this->decision($place)['revision']])->assertForbidden();
        $this->actingAs($this->admin)->deleteJson($url, ['revision' => $this->decision($place)['revision']])->assertUnprocessable()->assertJsonValidationErrors('decision');
        $place->forceFill(['status' => 'rejected', 'rejection_reason' => 'Cần bổ sung địa chỉ.'])->save();
        $this->get('/admin/reviews?status=rejected')->assertOk()->assertSee('Xóa đóng góp')->assertDontSee('Lịch sử xử lý');
        $stale = $this->decision($place)['revision'];
        $place->update(['name' => 'Tên đã sửa']);
        $this->deleteJson($url, ['revision' => $stale])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->delete($url, ['revision' => $this->decision($place)['revision']])->assertRedirect(route('admin.reviews.index', ['status' => 'rejected']));
        $this->assertSoftDeleted('dia_diem', ['id' => $place->id]);
        $this->get('/admin/reviews?status=rejected')->assertViewHas('places', fn ($places) => $places->total() === 0);
        $this->get('/admin/places?view=trash')->assertSee('Tên đã sửa');
    }

    public function test_workspace_filters_by_sender_and_service_and_selects_the_requested_page(): void
    {
        $first = $this->proposal();
        $first->update(['name' => 'Địa điểm riêng']);
        $this->user->update(['name' => 'Người gửi cần tìm']);
        $this->actingAs($this->admin)->get('/admin/reviews?q='.urlencode('Người gửi cần tìm').'&category_id='.$this->category->id)
            ->assertOk()->assertViewHas('selected', fn ($selected) => $selected->id === $first->id)->assertSee('Địa điểm riêng');
        $this->get('/admin/reviews?q=khong-tim-thay')->assertOk()->assertViewHas('selected', null)->assertSee('Không tìm thấy đóng góp');
        $this->get('/admin/reviews?q=%25')->assertOk()->assertViewHas('selected', null);
        for ($i = 0; $i < 9; $i++) {
            $this->proposal();
        }
        $this->actingAs($this->admin)->get('/admin/reviews?selected='.$first->id)->assertOk()
            ->assertViewHas('places', fn ($places) => $places->currentPage() === 2)
            ->assertViewHas('selected', fn ($selected) => $selected->id === $first->id);
        $this->getJson('/admin/reviews?category_id=999999')->assertUnprocessable();
    }

    public function test_workspace_approval_advances_to_next_matching_contribution_and_preserves_filters(): void
    {
        $first = $this->proposal();
        $next = $this->proposal();
        $filters = ['workspace' => 1, 'review_status' => 'pending', 'q' => 'MINH', 'category_id' => $this->category->id];
        $this->actingAs($this->admin)->post('/admin/reviews/'.$first->id, $this->decision($first, $filters))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.reviews.index', ['q' => 'MINH', 'category_id' => $this->category->id, 'status' => 'pending', 'selected' => $next->id]));
        $this->post('/admin/reviews/'.$next->id, $this->decision($next, array_merge($filters, ['decision' => 'reject', 'reason' => 'Cần địa chỉ đầy đủ.'])))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.reviews.index', ['q' => 'MINH', 'category_id' => $this->category->id, 'status' => 'pending']));
        $this->assertSame('rejected', $next->fresh()->status);
        $this->assertDatabaseCount('nhat_ky_duyet', 2);
    }

    public function test_workspace_renders_pending_decision_photos_map_and_rejection_dialog(): void
    {
        $place = $this->proposal(true);
        $response = $this->actingAs($this->admin)->get('http://127.0.0.1:8080/admin/reviews?selected='.$place->id);
        $response->assertOk()->assertSee('id="review-form"', false)->assertSee('data-review-reject-dialog', false)
            ->assertSee('id="review-location-map"', false)->assertSee('data-review-photo=', false)->assertSee('name="workspace" value="1"', false);
        if (getenv('STARTMAP_REVIEW_PREVIEW')) {
            file_put_contents(storage_path('framework/testing/review-workspace.html'), $response->getContent());
        }
    }

    public function test_non_admin_cannot_open_queue_or_send_decision_even_by_direct_http(): void
    {
        $place = $this->proposal();
        $this->get('/admin/reviews')->assertForbidden();
        $this->get('/admin/reviews/'.$place->id)->assertForbidden();
        $this->get('/admin/reviews/99999')->assertForbidden();
        $this->post('/admin/reviews/'.$place->id, $this->decision($place))->assertForbidden();
        $this->assertSame('pending', $place->fresh()->status);
        $this->assertDatabaseCount('nhat_ky_duyet', 0);
    }

    public function test_guest_cannot_review_and_disabled_admin_is_logged_out(): void
    {
        $place = $this->proposal();
        auth()->logout();
        $this->post('/admin/reviews/'.$place->id, $this->decision($place))->assertRedirect('/login');
        $this->admin->forceFill(['is_active' => false])->save();
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place))->assertRedirect('/login');
        $this->assertSame('pending', $place->fresh()->status);
    }

    public function test_approval_records_reviewer_and_log_and_publishes_only_allowlisted_data(): void
    {
        $place = $this->proposal(true);
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place))->assertSessionHasNoErrors()->assertRedirect('/admin/reviews/'.$place->id);
        $place->refresh();
        $this->assertSame('approved', $place->status);
        $this->assertTrue($place->is_public);
        $this->assertSame($this->admin->id, $place->reviewed_by);
        $this->assertSame($this->user->id, $place->submitted_by);
        $this->assertNotNull($place->reviewed_at);
        $this->assertNull($place->rejection_reason);
        $this->assertDatabaseHas('nhat_ky_duyet', ['place_id' => $place->id, 'decision' => 'approved', 'reviewed_by' => $this->admin->id, 'reason' => null]);
        $this->getJson('/api/places')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/places/'.$place->id)->assertOk()->assertJsonPath('data.images.0.url', '/place-images/'.$place->images->first()->id)
            ->assertJsonMissingPath('data.submitted_by')->assertJsonMissingPath('data.reviewed_by')
            ->assertJsonMissingPath('data.images.0.path')->assertJsonMissingPath('data.rejection_reason');
    }

    public function test_approval_can_keep_place_private_and_later_use_existing_publish_action(): void
    {
        $place = $this->proposal();
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place, ['is_public' => false]))->assertSessionHasNoErrors();
        $this->assertSame('approved', $place->fresh()->status);
        $this->assertFalse($place->fresh()->is_public);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
        $this->patch('/admin/places/'.$place->id.'/visibility', ['revision' => $this->decision($place)['revision'], 'is_public' => true])->assertSessionHasNoErrors();
        $this->getJson('/api/places/'.$place->id)->assertOk();
    }

    public function test_rejection_requires_reason_and_is_always_private(): void
    {
        $place = $this->proposal();
        $this->actingAs($this->admin);
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['decision' => 'reject']))->assertSessionHasErrors('reason');
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['decision' => 'reject', 'reason' => '   ']))->assertSessionHasErrors('reason');
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['decision' => 'reject', 'reason' => 'Cần địa chỉ chính xác.', 'is_public' => true]))->assertSessionHasNoErrors();
        $this->assertSame('rejected', $place->fresh()->status);
        $this->assertFalse($place->fresh()->is_public);
        $this->assertSame('Cần địa chỉ chính xác.', $place->fresh()->rejection_reason);
        $this->assertDatabaseHas('nhat_ky_duyet', ['place_id' => $place->id, 'decision' => 'rejected', 'reason' => 'Cần địa chỉ chính xác.']);
        $this->actingAs($this->user)->get('/my-proposals/'.$place->id)->assertOk()->assertSee('Cần địa chỉ chính xác.');
    }

    public function test_inactive_category_blocks_publication_but_allows_hidden_approval(): void
    {
        $place = $this->proposal();
        $this->category->update(['is_active' => false]);
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place))->assertSessionHasErrors('is_public');
        $this->assertSame('pending', $place->fresh()->status);
        $this->assertDatabaseCount('nhat_ky_duyet', 0);
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['is_public' => false]))->assertSessionHasNoErrors();
        $this->assertSame('approved', $place->fresh()->status);
        $this->assertFalse($place->fresh()->is_public);
    }

    public function test_stale_form_and_second_decision_cannot_overwrite_first_decision(): void
    {
        $place = $this->proposal();
        $data = $this->decision($place);
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $data)->assertSessionHasNoErrors();
        $this->post('/admin/reviews/'.$place->id, array_merge($data, ['decision' => 'reject', 'reason' => 'Không được ghi đè']))->assertSessionHasErrors('revision');
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['decision' => 'reject', 'reason' => 'Không được xử lý lần hai']))->assertSessionHasErrors('decision');
        $this->assertSame('approved', $place->fresh()->status);
        $this->assertDatabaseCount('nhat_ky_duyet', 1);
    }

    public function test_pending_place_changed_by_editor_invalidates_review_form(): void
    {
        $place = $this->proposal();
        $data = $this->decision($place);
        $place->update(['address' => 'Địa chỉ đã được sửa']);
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $data)->assertSessionHasErrors('revision');
        $this->assertSame('pending', $place->fresh()->status);
        $this->assertDatabaseCount('nhat_ky_duyet', 0);
    }

    public function test_deleted_place_cannot_be_reviewed(): void
    {
        $place = $this->proposal();
        $data = $this->decision($place);
        $place->delete();
        $this->actingAs($this->admin)->get('/admin/reviews/'.$place->id)->assertNotFound();
        $this->post('/admin/reviews/'.$place->id, $data)->assertNotFound();
        $this->assertDatabaseCount('nhat_ky_duyet', 0);
    }

    public function test_invalid_decision_or_privileged_payload_is_rejected(): void
    {
        $place = $this->proposal();
        $this->actingAs($this->admin);
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['decision' => 'whatever']))->assertSessionHasErrors('decision');
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['reviewed_by' => $this->other->id]))->assertSessionHasErrors('reviewed_by');
        $this->post('/admin/reviews/'.$place->id, $this->decision($place, ['status' => 'approved']))->assertSessionHasErrors('status');
        $this->assertSame('pending', $place->fresh()->status);
    }

    public function test_review_log_failure_rolls_back_place_decision(): void
    {
        $place = $this->proposal();
        DB::statement("CREATE TRIGGER qa_fail_review BEFORE INSERT ON nhat_ky_duyet BEGIN SELECT RAISE(FAIL, 'simulated log failure'); END");
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place))->assertStatus(500);
        $place->refresh();
        $this->assertSame('pending', $place->status);
        $this->assertFalse($place->is_public);
        $this->assertNull($place->reviewed_by);
        $this->assertDatabaseCount('nhat_ky_duyet', 0);
    }

    public function test_queue_defaults_pending_filters_and_escapes_reason(): void
    {
        $pending = $this->proposal();
        $approved = $this->proposal();
        $approved->name = 'Điểm đã duyệt';
        $approved->status = 'approved';
        $approved->reviewed_at = now();
        $approved->save();
        $this->actingAs($this->admin)->get('/admin/reviews')->assertOk()->assertSee($pending->name)->assertDontSee('Điểm đã duyệt');
        $this->get('/admin/reviews?status=approved')->assertOk()->assertSee('Điểm đã duyệt')->assertDontSee($pending->name);
        $this->getJson('/admin/reviews?status=bogus')->assertUnprocessable();
        $this->post('/admin/reviews/'.$pending->id, $this->decision($pending, ['decision' => 'reject', 'reason' => '<script>bad()</script>']))->assertSessionHasNoErrors();
        $this->actingAs($this->user)->get('/my-proposals/'.$pending->id)->assertSee('&lt;script&gt;bad()&lt;/script&gt;', false)->assertDontSee('<script>bad()</script>', false);
    }

    public function test_later_admin_edit_preserves_original_review_metadata_and_history(): void
    {
        $place = $this->proposal();
        $this->actingAs($this->admin)->post('/admin/reviews/'.$place->id, $this->decision($place))->assertSessionHasNoErrors();
        $place->refresh();
        $reviewedAt = $place->reviewed_at->toISOString();
        $otherAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        app(AdminPlaceService::class)->save(array_merge($this->data(), ['revision' => $this->decision($place)['revision'], 'is_public' => true, 'description' => 'Đã sửa thông tin']), $otherAdmin, $place);
        $place->refresh();
        $this->assertSame($this->admin->id, $place->reviewed_by);
        $this->assertSame($reviewedAt, $place->reviewed_at->toISOString());
        $this->assertDatabaseCount('nhat_ky_duyet', 1);
        $this->assertSame('Đã sửa thông tin', $place->description);
    }
}
