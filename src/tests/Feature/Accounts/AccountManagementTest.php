<?php

namespace Tests\Feature\Accounts;

use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AccountManagementTest extends AccountTestCase
{
    public function test_permanent_account_delete_preserves_places_and_history_and_removes_private_account_data(): void
    {
        Storage::fake('avatars');
        $this->target->forceFill(['role' => 'admin', 'avatar_path' => $this->target->id.'/test.png'])->save();
        Storage::disk('avatars')->put($this->target->avatar_path, 'test avatar');
        $category = Category::create(['name' => 'ATM', 'slug' => 'atm', 'is_active' => true]);
        $place = Place::forceCreate(['name' => 'Địa điểm giữ lại', 'address' => 'Địa chỉ kiểm thử', 'category_id' => $category->id, 'submitted_by' => $this->target->id, 'latitude' => 9.934, 'longitude' => 106.345, 'status' => 'approved', 'is_public' => true, 'reviewed_by' => $this->target->id, 'reviewed_at' => now()]);
        $log = $place->moderationLogs()->create(['reviewed_by' => $this->target->id, 'decision' => 'approved', 'created_at' => now()]);
        DB::table('dia_diem_da_luu')->insert(['user_id' => $this->target->id, 'place_id' => $place->id]);
        DB::table('phien_dang_nhap')->insert(['id' => 'session-to-delete', 'user_id' => $this->target->id, 'payload' => 'test', 'last_activity' => time()]);
        DB::table('ma_dat_lai_mat_khau')->insert(['email' => $this->target->email, 'token' => 'test-reset', 'created_at' => now()]);
        $this->actingAs($this->admin)->delete(route('admin.accounts.destroy', $this->target), ['revision' => $this->payload()['revision']])
            ->assertRedirect(route('admin.accounts.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('nguoi_dung', ['id' => $this->target->id]);
        $this->assertDatabaseHas('dia_diem', ['id' => $place->id, 'submitted_by' => null, 'reviewed_by' => null, 'is_public' => true]);
        $this->assertDatabaseHas('nhat_ky_duyet', ['id' => $log->id, 'reviewed_by' => null, 'decision' => 'approved']);
        $this->assertDatabaseMissing('dia_diem_da_luu', ['user_id' => $this->target->id]);
        $this->assertDatabaseMissing('phien_dang_nhap', ['user_id' => $this->target->id]);
        $this->assertDatabaseMissing('ma_dat_lai_mat_khau', ['email' => $this->target->email]);
        Storage::disk('avatars')->assertMissing($this->target->avatar_path);
        $this->getJson('/api/places/'.$place->id)->assertOk();
    }

    public function test_permanent_account_delete_requires_admin_current_version_and_disallows_self_delete(): void
    {
        $url = route('admin.accounts.destroy', $this->target);
        $data = ['revision' => $this->payload()['revision']];
        $this->deleteJson($url, $data)->assertUnauthorized();
        $this->actingAs($this->target)->deleteJson($url, $data)->assertForbidden();
        $this->actingAs($this->admin)->deleteJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->deleteJson(route('admin.accounts.destroy', $this->admin), ['revision' => $this->payload(true, $this->admin)['revision']])->assertUnprocessable()->assertJsonValidationErrors('account');
        $this->target->update(['name' => 'Tên đã cập nhật']);
        $this->deleteJson($url, $data)->assertUnprocessable()->assertJsonValidationErrors('revision');
        $this->assertDatabaseHas('nguoi_dung', ['id' => $this->target->id]);
        $this->get('/admin/accounts')->assertOk()->assertSee('Xóa vĩnh viễn')->assertDontSee('Đang hoạt động')
            ->assertDontSee('action="'.route('admin.accounts.destroy', $this->admin).'"', false);
    }

    public function test_failed_account_delete_preserves_user_avatar_and_session(): void
    {
        Storage::fake('avatars');
        $this->target->forceFill(['avatar_path' => $this->target->id.'/test.png'])->save();
        Storage::disk('avatars')->put($this->target->avatar_path, 'test avatar');
        DB::table('phien_dang_nhap')->insert(['id' => 'keep-session', 'user_id' => $this->target->id, 'payload' => 'test', 'last_activity' => time()]);
        DB::unprepared('CREATE TRIGGER fail_account_delete BEFORE DELETE ON nguoi_dung WHEN OLD.id = '.(int) $this->target->id." BEGIN SELECT RAISE(ABORT, 'delete test failure'); END");
        $this->actingAs($this->admin)->deleteJson(route('admin.accounts.destroy', $this->target), ['revision' => $this->payload()['revision']])->assertServerError();
        $this->assertDatabaseHas('nguoi_dung', ['id' => $this->target->id]);
        $this->assertDatabaseHas('phien_dang_nhap', ['id' => 'keep-session']);
        Storage::disk('avatars')->assertExists($this->target->avatar_path);
    }

    public function test_admin_navigation_hides_personal_lists_on_all_pages_but_keeps_them_for_users(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin')->assertRedirect(route('admin.reviews.index'));
        foreach (['/', '/account', '/admin/accounts'] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('data-map-nav="saved"', false)
                ->assertDontSee('data-map-nav="contributions"', false);
        }
        $this->actingAs($this->target)->get('/account')->assertOk()
            ->assertSee('data-map-nav="saved"', false)
            ->assertSee('data-map-nav="contributions"', false);
    }

    public function test_guest_and_non_admin_cannot_list_or_change_accounts(): void
    {
        $this->get('/admin/accounts')->assertRedirect('/login');
        $this->patch($this->endpoint(), $this->payload())->assertRedirect('/login');
        $this->actingAs($this->target)->get('/admin/accounts')->assertForbidden();
        $this->patch($this->endpoint(), $this->payload())->assertForbidden();
        $this->patch('/admin/accounts/999999', $this->payload())->assertForbidden();
        $this->assertTrue($this->target->fresh()->is_active);
    }

    public function test_admin_list_contains_accounts_but_no_credentials_or_versions(): void
    {
        $this->actingAs($this->admin)->get('/admin/accounts')->assertOk()->assertSee('target@example.test')
            ->assertSee('Người dùng kiểm thử')->assertDontSee($this->target->password)
            ->assertDontSee($this->target->remember_token)->assertDontSee('name="auth_version"', false)
            ->assertDontSee('name="password"', false)->assertDontSee('name="role" value="admin"', false);
    }

    public function test_filters_search_name_email_role_status_and_escape_wildcards(): void
    {
        $locked = User::factory()->create(['name' => 'Tài khoản 100% đặc biệt', 'email' => 'locked@example.test', 'is_active' => false]);
        $this->actingAs($this->admin)->get('/admin/accounts?q=target%40example.test')->assertOk()->assertSee('target@example.test')->assertDontSee('locked@example.test');
        $this->get('/admin/accounts?role=admin')->assertOk()->assertSee($this->admin->email)->assertDontSee('target@example.test');
        $this->get('/admin/accounts?status=locked')->assertOk()->assertSee($locked->email)->assertDontSee('target@example.test');
        $this->get('/admin/accounts?q=100%25')->assertOk()->assertSee($locked->email)->assertDontSee('target@example.test');
        $this->get('/admin/accounts?q=%27%20OR%201%3D1%20--')->assertOk()
            ->assertViewHas('managerAccounts', fn ($accounts) => $accounts->total() === 0)
            ->assertViewHas('userAccounts', fn ($accounts) => $accounts->total() === 0);
        $this->get('/admin/accounts?role=user&status=active&q=target')->assertOk()->assertSee('target@example.test')->assertDontSee($this->admin->email);
    }

    public function test_invalid_filter_values_are_rejected_and_list_is_paginated(): void
    {
        $this->actingAs($this->admin);
        foreach (['role=superadmin', 'status=anything', 'page=0', 'managers_page=0', 'users_page=0', 'q[]=invalid'] as $query) {
            $this->getJson('/admin/accounts?'.$query)->assertUnprocessable();
        }
        User::factory()->count(16)->create();
        $this->get('/admin/accounts')->assertOk()
            ->assertViewHas('managerAccounts', fn ($accounts) => $accounts->total() === 1 && $accounts->count() === 1)
            ->assertViewHas('userAccounts', fn ($accounts) => $accounts->total() === 17 && $accounts->count() === 15)
            ->assertSeeInOrder(['Tài khoản quản lý', $this->admin->email, 'Tài khoản người dùng'])
            ->assertDontSee('class="cp-admin-search', false)->assertDontSee('<th scope="col">Vai trò</th>', false);
        $this->get('/admin/accounts?users_page=2')->assertOk()
            ->assertViewHas('managerAccounts', fn ($accounts) => $accounts->count() === 1)
            ->assertViewHas('userAccounts', fn ($accounts) => $accounts->count() === 2);
        User::factory()->count(16)->create(['role' => 'admin']);
        $this->get('/admin/accounts?managers_page=2')->assertOk()
            ->assertViewHas('managerAccounts', fn ($accounts) => $accounts->count() === 2)
            ->assertViewHas('userAccounts', fn ($accounts) => $accounts->count() === 15);
    }

    public function test_account_avatar_is_available_only_to_admins_and_missing_files_return_not_found(): void
    {
        Storage::fake('avatars');
        $path = '3cd44e01-e29b-41d4-a716-446655440000.png';
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aE1cAAAAASUVORK5CYII=');
        Storage::disk('avatars')->put($path, $bytes);
        $this->target->forceFill(['avatar_path' => $path])->save();
        $url = route('admin.accounts.avatar', $this->target, false);

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->target)->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertOk()
            ->assertHeader('Content-Type', 'image/png')->assertHeader('Cache-Control', 'no-store, private')
            ->assertStreamedContent($bytes);
        $this->get('/admin/accounts')->assertOk()->assertSee($url, false)->assertDontSee($path);
        $this->get('/admin/accounts/999999/avatar')->assertNotFound();
        $this->get(route('admin.accounts.avatar', $this->admin, false))->assertNotFound();
        Storage::disk('avatars')->delete($path);
        $this->get($url)->assertNotFound();
    }

    public function test_admin_can_lock_and_unlock_without_changing_role_or_password(): void
    {
        $original = $this->target->getRawOriginal('password');
        $token = $this->target->remember_token;
        $this->actingAs($this->admin)->patch($this->endpoint(), $this->payload())->assertSessionHasNoErrors()->assertRedirect('/admin/accounts');
        $this->assertFalse($this->target->fresh()->is_active);
        $this->assertSame(1, $this->target->fresh()->auth_version);
        $this->assertNotSame($token, $this->target->fresh()->remember_token);
        $this->patch($this->endpoint(), $this->payload(true))->assertSessionHasNoErrors();
        $this->assertTrue($this->target->fresh()->is_active);
        $this->assertSame(2, $this->target->fresh()->auth_version);
        $this->assertSame('user', $this->target->fresh()->role);
        $this->assertSame($original, $this->target->fresh()->getRawOriginal('password'));
    }

    public function test_admin_cannot_lock_self_when_another_admin_is_active(): void
    {
        User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($this->admin)->patch($this->endpoint($this->admin), $this->payload(false, $this->admin))->assertSessionHasErrors('is_active');
        $this->assertTrue($this->admin->fresh()->is_active);
        $this->assertSame(0, $this->admin->fresh()->auth_version);
    }

    public function test_last_active_admin_cannot_be_locked_even_with_inactive_admins_present(): void
    {
        User::factory()->create(['role' => 'admin', 'is_active' => false]);
        $this->actingAs($this->admin)->patch($this->endpoint($this->admin), $this->payload(false, $this->admin))->assertSessionHasErrors(['is_active' => 'Phải giữ ít nhất một admin đang hoạt động.']);
        $this->assertSame(1, User::where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_can_lock_another_admin_and_remaining_admin_can_still_work(): void
    {
        $other = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($this->admin)->patch($this->endpoint($other), $this->payload(false, $other))->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()->is_active);
        $this->get('/admin/accounts')->assertOk();
        $this->assertSame(1, User::where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_lock_is_explicit_and_stale_or_replayed_forms_cannot_toggle_state(): void
    {
        $payload = $this->payload();
        $this->actingAs($this->admin)->patch($this->endpoint(), $payload)->assertSessionHasNoErrors();
        $this->patch($this->endpoint(), $payload)->assertSessionHasErrors('revision');
        $this->assertFalse($this->target->fresh()->is_active);
        $this->patch($this->endpoint(), $this->payload(true))->assertSessionHasNoErrors();
        $this->patch($this->endpoint(), $payload)->assertSessionHasErrors('revision');
        $this->assertTrue($this->target->fresh()->is_active);
        $this->assertSame(2, $this->target->fresh()->auth_version);
    }

    public function test_noop_does_not_revoke_sessions_and_get_does_not_write(): void
    {
        $token = $this->target->remember_token;
        $this->actingAs($this->admin)->patch($this->endpoint(), $this->payload(true))->assertSessionHasNoErrors();
        $this->get($this->endpoint())->assertMethodNotAllowed();
        $this->assertSame(0, $this->target->fresh()->auth_version);
        $this->assertSame($token, $this->target->fresh()->remember_token);
    }

    public static function privilegedFields(): array
    {
        return [['role', 'admin'], ['password', 'Hijack12345'], ['email', 'hijack@example.test'], ['name', 'Họ tên khác'], ['auth_version', 999], ['remember_token', 'forged'], ['id', 999]];
    }

    #[DataProvider('privilegedFields')]
    public function test_status_endpoint_rejects_unrelated_account_changes(string $field, mixed $value): void
    {
        $this->actingAs($this->admin)->patch($this->endpoint(), array_merge($this->payload(), [$field => $value]))->assertSessionHasErrors($field);
        $this->assertTrue($this->target->fresh()->is_active);
        $this->assertSame('user', $this->target->fresh()->role);
        $this->assertSame('target@example.test', $this->target->fresh()->email);
    }

    public function test_missing_or_invalid_status_and_revision_are_rejected(): void
    {
        $this->actingAs($this->admin);
        $this->patch($this->endpoint(), ['is_active' => false])->assertSessionHasErrors('revision');
        $this->patch($this->endpoint(), ['revision' => $this->payload()['revision']])->assertSessionHasErrors('is_active');
        $this->patch($this->endpoint(), array_merge($this->payload(), ['is_active' => 'toggle']))->assertSessionHasErrors('is_active');
        $this->patch($this->endpoint(), array_merge($this->payload(), ['revision' => 'forged']))->assertSessionHasErrors('revision');
        $this->patch('/admin/accounts/999999', $this->payload())->assertNotFound();
        $this->assertTrue($this->target->fresh()->is_active);
    }

    public function test_service_rechecks_actor_role_and_status_inside_transaction(): void
    {
        $stale = $this->admin;
        User::whereKey($stale->id)->update(['is_active' => false]);
        try {
            app(AdminAccountService::class)->setActive($this->target, false, $this->payload()['revision'], $stale);
            $this->fail('Revoked admin must be denied');
        } catch (HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
        $this->assertTrue($this->target->fresh()->is_active);
    }

    public function test_database_failure_rolls_back_status_version_and_remember_token(): void
    {
        $before = $this->target->fresh()->getRawOriginal();
        DB::statement('CREATE TRIGGER qa_fail_account BEFORE UPDATE ON nguoi_dung WHEN OLD.id = '.(int) $this->target->id." BEGIN SELECT RAISE(FAIL, 'simulated status failure'); END");
        try {
            app(AdminAccountService::class)->setActive($this->target, false, $this->payload()['revision'], $this->admin);
            $this->fail('Expected write failure');
        } catch (QueryException $error) {
            $this->assertStringContainsString('simulated status failure', $error->getMessage());
        }
        $this->assertSame($before, $this->target->fresh()->getRawOriginal());
    }

    public function test_account_names_are_escaped_and_admin_has_no_self_lock_button(): void
    {
        $this->target->name = '<script>alert(1)</script>';
        $this->target->save();
        $this->actingAs($this->admin)->get('/admin/accounts')->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('action="'.route('admin.accounts.update', $this->admin).'"', false);
    }
}
