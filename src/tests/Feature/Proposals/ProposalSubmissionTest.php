<?php

namespace Tests\Feature\Proposals;

use App\Models\Place;
use App\Services\ProposalService;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

class ProposalSubmissionTest extends ProposalTestCase
{
    public function test_contribution_saves_phone_and_still_requires_approval(): void
    {
        $this->actingAs($this->user)->post(route('proposals.store'), $this->data(['phone' => '0939 099 488']))->assertRedirect();
        $place = Place::latest('id')->firstOrFail();
        $this->assertSame('0939 099 488', $place->thong_tin_bo_sung['phone']);
        $this->assertSame('pending', $place->status);
        $this->assertFalse($place->is_public);
    }

    public function test_contribution_rejects_invalid_phone(): void
    {
        $this->actingAs($this->user)->postJson(route('proposals.store'), $this->data(['phone' => 'abc']))->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->assertSame(0, Place::count());
    }

    private function listedProposal(string $name, string $status = 'pending', ?int $owner = null): Place
    {
        return Place::forceCreate(array_merge($this->data(['name' => $name]), [
            'submitted_by' => $owner ?? $this->user->id, 'status' => $status, 'is_public' => false,
            'reviewed_by' => $status === 'pending' ? null : $this->admin->id,
            'reviewed_at' => $status === 'pending' ? null : now(),
            'rejection_reason' => $status === 'rejected' ? 'Cần kiểm tra lại vị trí.' : null,
        ]));
    }

    public function test_contribution_counts_and_status_filter_are_scoped_to_the_current_user(): void
    {
        $pending = $this->listedProposal('Điểm đang chờ');
        $this->listedProposal('Điểm đã duyệt', 'approved');
        $this->listedProposal('Điểm từ chối', 'rejected');
        $this->listedProposal('Điểm của người khác', 'approved', $this->other->id);
        $this->listedProposal('Điểm đã xóa')->delete();
        $this->actingAs($this->user)->get('/my-proposals?status=pending')->assertOk()
            ->assertViewHas('counts', ['total' => 3, 'approved' => 1, 'pending' => 1, 'rejected' => 1])
            ->assertViewHas('places', fn ($places) => $places->pluck('id')->all() === [$pending->id]);
    }

    public function test_contribution_search_treats_like_wildcards_as_literal_characters(): void
    {
        $match = $this->listedProposal('ATM%_ đúng');
        $this->listedProposal('ATM123 khác');
        $this->listedProposal('ATM%_ riêng tư', 'pending', $this->other->id);
        $this->actingAs($this->user)->get('/my-proposals?'.http_build_query(['q' => ' ATM%_ ']))
            ->assertOk()->assertViewHas('places', fn ($places) => $places->pluck('id')->all() === [$match->id]);
    }

    public function test_contribution_sort_and_pagination_preserve_filters(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $this->listedProposal('ATM '.$i, 'approved');
        }
        $response = $this->actingAs($this->user)->get('/my-proposals?status=approved&q=ATM&sort=oldest');
        $response->assertOk()->assertViewHas('places', fn ($places) => $places->first()->id === Place::min('id') && $places->total() === 11);
        $url = $response->viewData('places')->nextPageUrl();
        foreach (['status=approved', 'q=ATM', 'sort=oldest', 'page=2'] as $parameter) {
            $this->assertStringContainsString($parameter, $url);
        }
        $this->get('/my-proposals?status=approved&q=ATM&sort=latest')
            ->assertOk()->assertViewHas('places', fn ($places) => $places->first()->id === Place::max('id'));
    }

    public function test_invalid_contribution_filters_are_rejected(): void
    {
        $this->actingAs($this->user)->getJson('/my-proposals?'.http_build_query([
            'status' => 'private', 'sort' => 'invalid', 'q' => ['bad'], 'page' => 0,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['status', 'sort', 'q', 'page']);
    }

    public function test_guest_cannot_open_or_submit_proposals(): void
    {
        foreach (['/proposals/create', '/my-proposals', '/my-proposals/999'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/proposals', $this->data())->assertRedirect('/login');
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_active_user_sees_only_active_categories_and_map_picker(): void
    {
        $this->category->update(['is_active' => false]);
        $this->actingAs($this->user)->get('/proposals/create')->assertOk()->assertSee('Chưa có loại tiện ích');
        $this->category->update(['is_active' => true]);
        $this->get('/proposals/create')->assertOk()->assertSee('id="admin-place-map"', false)
            ->assertSee('type="hidden" name="latitude"', false)->assertSee('name="images[]"', false);
    }

    public function test_new_proposal_is_pending_private_owned_and_has_no_review_metadata(): void
    {
        $place = $this->proposal();
        $this->assertSame($this->user->id, $place->submitted_by);
        $this->assertSame('pending', $place->status);
        $this->assertFalse($place->is_public);
        $this->assertNull($place->reviewed_by);
        $this->assertNull($place->reviewed_at);
        $this->assertNull($place->rejection_reason);
        $this->getJson('/api/places')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/places/'.$place->id)->assertNotFound();
    }

    public function test_three_real_images_are_saved_privately_with_generated_names(): void
    {
        $this->actingAs($this->user)->post('/proposals', $this->data(['images' => [
            UploadedFile::fake()->image('photo.jpg'), UploadedFile::fake()->image('photo.png'), UploadedFile::fake()->image('photo.webp'),
        ]]))->assertSessionHasNoErrors()->assertRedirect();
        $place = Place::firstOrFail();
        $this->assertCount(3, $place->images);
        foreach ($place->images as $image) {
            Storage::disk('place_images')->assertExists($image->path);
            $this->assertMatchesRegularExpression('#^'.$place->id.'/[a-f0-9-]{36}\.(jpg|png|webp)$#', $image->path);
            $this->assertContains($image->mime_type, ['image/jpeg', 'image/png', 'image/webp']);
            $this->assertGreaterThan(0, $image->size);
            $this->assertFileDoesNotExist(public_path('storage/'.$image->path));
        }
    }

    public static function forbiddenFields(): array
    {
        return [['status', 'approved'], ['submitted_by', 999], ['is_public', true], ['reviewed_by', 999],
            ['reviewed_at', '2026-11-02'], ['rejection_reason', 'fake'], ['role', 'admin'], ['deleted_at', '2026-11-02']];
    }

    #[DataProvider('forbiddenFields')]
    public function test_user_cannot_supply_privileged_fields(string $field, mixed $value): void
    {
        $this->actingAs($this->user)->post('/proposals', $this->data([$field => $value]))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_invalid_or_inactive_category_and_missing_map_are_rejected(): void
    {
        $this->actingAs($this->user);
        $this->post('/proposals', $this->data(['category_id' => 999]))->assertSessionHasErrors('category_id');
        $this->category->update(['is_active' => false]);
        $this->post('/proposals', $this->data())->assertSessionHasErrors('category_id');
        $this->category->update(['is_active' => true]);
        $this->post('/proposals', $this->data(['latitude' => '', 'longitude' => '']))->assertSessionHasErrors(['latitude', 'longitude']);
        $this->post('/proposals', $this->data(['latitude' => 91]))->assertSessionHasErrors('latitude');
        $this->post('/proposals', $this->data(['longitude' => -181]))->assertSessionHasErrors('longitude');
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_invalid_uploads_leave_no_records_or_files(): void
    {
        $this->actingAs($this->user);
        $cases = [
            ['images' => array_map(fn () => UploadedFile::fake()->image('a.jpg'), range(1, 4))],
            ['images' => [UploadedFile::fake()->image('large.jpg')->size(2049)]],
            ['images' => [UploadedFile::fake()->image('wide.jpg', 6001, 1)]],
            ['images' => [UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo "fake";')]],
            ['images' => [UploadedFile::fake()->createWithContent('evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')]],
            ['images' => [UploadedFile::fake()->image('animated.gif')]],
            ['images' => [UploadedFile::fake()->image('evil.php')]],
            ['images' => 'not-an-array'],
            ['images' => ['wrong-key' => UploadedFile::fake()->image('a.png')]],
        ];
        foreach ($cases as $case) {
            $this->post('/proposals', $this->data($case))->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('dia_diem', 0);
        $this->assertDatabaseCount('anh_dia_diem', 0);
        $this->assertSame([], Storage::disk('place_images')->allFiles());
    }

    public function test_locked_account_cannot_submit(): void
    {
        $this->user->forceFill(['is_active' => false])->save();
        $this->actingAs($this->user)->post('/proposals', $this->data())->assertRedirect('/login');
        $this->assertDatabaseCount('dia_diem', 0);
    }

    public function test_only_owner_can_read_proposal_and_list_excludes_other_users(): void
    {
        $place = $this->proposal();
        $this->get('/my-proposals')->assertOk()->assertSee($place->name);
        $this->get('/my-proposals/'.$place->id)->assertOk()->assertSee('Chờ duyệt');
        $this->actingAs($this->other)->get('/my-proposals')->assertOk()->assertDontSee($place->name);
        $this->get('/my-proposals/'.$place->id)->assertNotFound();
        $this->actingAs($this->admin)->get('/my-proposals/'.$place->id)->assertNotFound();
        $this->get('/admin/reviews/'.$place->id)->assertOk();
    }

    public function test_soft_deleted_proposal_is_not_in_owner_list_or_detail(): void
    {
        $place = $this->proposal();
        $place->delete();
        $this->get('/my-proposals')->assertOk()->assertDontSee($place->name);
        $this->get('/my-proposals/'.$place->id)->assertNotFound();
    }

    public function test_storage_failure_rolls_back_database_and_cleans_prior_files(): void
    {
        $disk = Storage::disk('place_images');
        $fake = \Mockery::mock(FilesystemAdapter::class);
        $fake->shouldReceive('put')->once()->ordered()->andReturnUsing(fn ($path, $stream) => $disk->put($path, $stream));
        $fake->shouldReceive('delete')->andReturnUsing(fn ($path) => $disk->delete($path));
        $fake->shouldReceive('put')->once()->ordered()->andThrow(new \RuntimeException('simulated second write failure'));
        Storage::shouldReceive('disk')->with('place_images')->andReturn($fake);
        try {
            app(ProposalService::class)->submit($this->data(['images' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.png')]]), $this->user);
            $this->fail('Expected storage exception');
        } catch (\RuntimeException $error) {
            $this->assertSame('simulated second write failure', $error->getMessage());
        }
        $this->assertDatabaseCount('dia_diem', 0);
        $this->assertDatabaseCount('anh_dia_diem', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_database_failure_after_image_write_removes_image(): void
    {
        DB::statement("CREATE TRIGGER qa_fail_image BEFORE INSERT ON anh_dia_diem BEGIN SELECT RAISE(FAIL, 'simulated image DB failure'); END");
        try {
            app(ProposalService::class)->submit($this->data(['images' => [UploadedFile::fake()->image('one.jpg')]]), $this->user);
            $this->fail('Expected DB exception');
        } catch (QueryException $error) {
            $this->assertStringContainsString('simulated image DB failure', $error->getMessage());
        }
        $this->assertDatabaseCount('dia_diem', 0);
        $this->assertDatabaseCount('anh_dia_diem', 0);
        $this->assertSame([], Storage::disk('place_images')->allFiles());
    }

    public function test_form_escapes_user_content_and_retains_fields_after_validation_error(): void
    {
        $place = $this->proposal();
        $place->update(['description' => '<script>alert(1)</script>']);
        $this->get('/my-proposals/'.$place->id)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->from('/proposals/create')->post('/proposals', $this->data(['address' => '']))->assertRedirect('/proposals/create')->assertSessionHasErrors('address')->assertSessionHasInput('name', '[MINH HỌA] Điểm đề xuất');
    }

    public function test_owner_list_is_paginated_and_cannot_switch_owner_via_query(): void
    {
        for ($i = 0; $i < 11; $i++) {
            Place::forceCreate(array_merge($this->data(), ['name' => 'Điểm phân trang '.$i, 'submitted_by' => $this->user->id, 'status' => 'pending', 'is_public' => false]));
        }
        Place::forceCreate(array_merge($this->data(), ['name' => 'Đề xuất riêng của người khác', 'submitted_by' => $this->other->id, 'status' => 'pending', 'is_public' => false]));
        $this->actingAs($this->user)->get('/my-proposals?submitted_by='.$this->other->id)->assertOk()->assertViewHas('places', fn ($places) => $places->total() === 11 && $places->count() === 10)->assertDontSee('Đề xuất riêng của người khác');
        $this->get('/my-proposals?page=2')->assertOk()->assertViewHas('places', fn ($places) => $places->count() === 1)->assertDontSee('Đề xuất riêng của người khác');
    }

    public function test_user_cannot_edit_or_delete_submitted_place_via_http(): void
    {
        $place = $this->proposal();
        $this->put('/proposals/'.$place->id, $this->data(['name' => 'Bị sửa']))->assertNotFound();
        $this->delete('/proposals/'.$place->id)->assertNotFound();
        $this->put('/admin/places/'.$place->id, $this->data())->assertForbidden();
        $this->delete('/admin/places/'.$place->id)->assertForbidden();
        $this->assertSame('[MINH HỌA] Điểm đề xuất', $place->fresh()->name);
        $this->assertNull($place->fresh()->deleted_at);
    }
}
