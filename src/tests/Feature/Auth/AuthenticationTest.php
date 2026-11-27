<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\RequireAdmin;
use App\Models\Category;
use App\Models\Place;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class AuthenticationTest extends AuthTestCase
{
    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nguyễn Văn An', 'email' => 'an@example.com',
            'password' => 'Matkhau123', 'password_confirmation' => 'Matkhau123',
        ], $overrides);
    }

    public function test_guest_can_view_home_and_auth_forms(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk()->assertSee('name="_token"', false);
        $this->get('/register')->assertOk()->assertSee('name="_token"', false);
    }

    public function test_registration_creates_only_an_active_regular_user_with_a_hashed_password(): void
    {
        $this->post('/register', $this->registration(['email' => ' AN@EXAMPLE.COM ']))
            ->assertRedirect(route('account.show'));
        $user = User::sole();
        $this->assertSame('an@example.com', $user->email);
        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Matkhau123', $user->password));
        $this->assertNotSame('Matkhau123', $user->password);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_registration_cannot_set_admin_role(): void
    {
        $this->postJson('/register', $this->registration(['role' => 'admin']))
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseCount('nguoi_dung', 0);
        $this->assertGuest('web');
    }

    public function test_registration_accepts_eight_character_passwords_without_complexity_requirements(): void
    {
        foreach (['88888888', 'abcdefgh', '!!!!!!!!'] as $index => $password) {
            $this->post('/register', $this->registration([
                'email' => "simple{$index}@example.com",
                'password' => $password, 'password_confirmation' => $password,
            ]))->assertRedirect(route('account.show'));

            $user = User::where('email', "simple{$index}@example.com")->sole();
            $this->assertTrue(Hash::check($password, $user->password));
            $this->assertAuthenticatedAs($user, 'web');
            $this->post('/logout');
        }
    }

    public function test_registration_rejects_passwords_shorter_than_eight_characters(): void
    {
        $this->postJson('/register', $this->registration([
            'password' => '1234567', 'password_confirmation' => '1234567',
        ]))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('nguoi_dung', 0);
    }

    public function test_hash_looking_password_is_still_treated_as_plain_user_input(): void
    {
        $password = Hash::make('Secret1234');
        $this->post('/register', $this->registration([
            'password' => $password, 'password_confirmation' => $password,
        ]))->assertRedirect(route('account.show'));
        $this->assertTrue(Hash::check($password, User::sole()->password));
        $this->assertNotSame($password, User::sole()->password);
    }

    public function test_registration_cannot_set_account_status(): void
    {
        $this->postJson('/register', $this->registration(['is_active' => false]))
            ->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->assertDatabaseCount('nguoi_dung', 0);
    }

    public function test_duplicate_email_is_rejected_after_normalization(): void
    {
        User::factory()->create(['email' => 'an@example.com']);
        $this->postJson('/register', $this->registration(['email' => 'AN@EXAMPLE.COM']))
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('nguoi_dung', 1);
    }

    public function test_invalid_registration_fields_are_rejected(): void
    {
        $this->postJson('/register', $this->registration([
            'name' => ' ', 'email' => 'khong-phai-email',
            'password' => '123', 'password_confirmation' => 'different',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('nguoi_dung', 0);
    }

    public function test_multibyte_password_over_bcrypt_limit_is_rejected(): void
    {
        $password = str_repeat('ắ', 25).'1';
        $this->postJson('/register', $this->registration([
            'password' => $password, 'password_confirmation' => $password,
        ]))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('nguoi_dung', 0);
    }

    public function test_active_user_can_login_and_session_id_changes(): void
    {
        $user = User::factory()->create(['email' => 'an@example.com']);
        $this->get('/login');
        $sessionId = session()->getId();
        $this->post('/login', ['email' => ' AN@EXAMPLE.COM ', 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($sessionId, session()->getId());
    }

    public function test_null_byte_password_is_rejected_without_server_error(): void
    {
        $password = "Matkhau123\0";
        $this->postJson('/register', $this->registration([
            'password' => $password, 'password_confirmation' => $password,
        ]))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('nguoi_dung', 0);
    }

    public function test_admin_login_redirects_to_explore_and_can_access_admin_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->get('/admin')->assertRedirect(route('admin.reviews.index'));
    }

    public function test_incorrect_password_does_not_authenticate(): void
    {
        $user = User::factory()->create();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest('web');
    }

    public function test_locked_account_cannot_login_even_with_the_correct_password(): void
    {
        $user = User::factory()->create(['is_active' => false, 'role' => 'admin']);
        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest('web');
    }

    public function test_failed_login_is_limited_per_email_and_ip(): void
    {
        $credentials = ['email' => 'an@example.com', 'password' => 'wrong'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', $credentials)->assertUnprocessable();
        }
        $this->postJson('/login', $credentials)->assertUnprocessable()
            ->assertJsonPath('errors.email.0', fn ($message) => str_contains($message, 'quá nhiều lần'));
        $this->assertSame(5, RateLimiter::attempts('login:'.hash('sha256', 'an@example.com|127.0.0.1')));
    }

    public function test_guest_must_login_before_viewing_account_or_admin(): void
    {
        $this->get('/account')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->getJson('/admin')->assertUnauthorized();
    }

    public function test_regular_user_is_forbidden_even_when_requesting_admin_directly_as_json(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->get('/account')->assertOk();
        $this->get('/admin')->assertForbidden();
        $this->getJson('/admin')->assertForbidden();
    }

    public function test_admin_route_has_backend_authentication_and_authorization_middleware(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $route = Route::getRoutes()->getByName('admin.dashboard');
        $middleware = app('router')->gatherRouteMiddleware($route);
        $this->assertContains(Authenticate::class.':web', $middleware);
        $this->assertContains(EnsureAccountIsActive::class, $middleware);
        $this->assertContains(RequireAdmin::class, $middleware);
    }

    public function test_admin_middleware_also_blocks_a_direct_write_request(): void
    {
        // Endpoint chỉ tồn tại trong test để kiểm tra middleware cho POST.
        Route::middleware(['web', 'auth:web', 'admin'])->post('/_tests/admin-action', fn () => response()->noContent());
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->postJson('/_tests/admin-action')->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web')->postJson('/_tests/admin-action')->assertNoContent();
    }

    public function test_locking_an_existing_session_logs_the_user_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->get('/account')->assertOk();
        $user->forceFill(['is_active' => false])->save();
        $this->get('/account')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_locked_admin_session_is_denied_for_json_requests(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin, 'web');
        $admin->forceFill(['is_active' => false])->save();
        $this->getJson('/admin')->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_logged_in_user_is_redirected_away_from_guest_forms(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $this->get('/login')->assertRedirect(route('home'));
        $this->get('/register')->assertRedirect(route('home'));
    }

    public function test_logout_invalidates_session_and_is_post_only(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->get('/account')->assertOk();
        $this->withSession(['private_marker' => 'must-be-removed']);
        $oldToken = session()->token();
        $this->get('/logout')->assertStatus(405);
        $this->post('/logout')->assertRedirect(route('home'))->assertSessionMissing('private_marker');
        $this->assertGuest('web');
        $this->assertNotSame($oldToken, session()->token());
        $this->get('/account')->assertRedirect(route('login'));
    }

    public function test_account_name_is_escaped_in_html(): void
    {
        $user = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $this->actingAs($user, 'web')->get('/account')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_cli_can_create_admin_without_hardcoded_credentials(): void
    {
        $this->artisan('app:create-admin', ['--email' => 'admin@example.com', '--name' => 'Quản trị viên'])
            ->expectsQuestion('Mật khẩu (ít nhất 8 ký tự)', '88888888')
            ->expectsQuestion('Nhập lại mật khẩu', '88888888')->assertSuccessful();
        $admin = User::sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Hash::check('88888888', $admin->password));
    }

    public function test_cli_never_promotes_or_overwrites_an_existing_account(): void
    {
        $user = User::factory()->create(['email' => 'existing@example.com']);
        $oldPassword = $user->password;
        $this->artisan('app:create-admin', ['--email' => $user->email, '--name' => 'Admin'])
            ->assertFailed();
        $this->assertSame('user', $user->fresh()->role);
        $this->assertSame($oldPassword, $user->fresh()->password);
    }

    private function saveablePlace(array $overrides = []): Place
    {
        $category = Category::create(['name' => 'ATM', 'slug' => 'atm', 'is_active' => true]);

        return Place::forceCreate(array_merge([
            'category_id' => $category->id, 'name' => 'ATM kiểm thử', 'address' => 'Trà Vinh',
            'latitude' => 9.934, 'longitude' => 106.345, 'status' => 'approved', 'is_public' => true,
            'submitted_by' => User::query()->firstOrFail()->id,
            'reviewed_by' => User::query()->firstOrFail()->id, 'reviewed_at' => now(),
        ], $overrides));
    }

    public function test_saved_places_require_login(): void
    {
        $this->get('/saved')->assertRedirect(route('login'));
        $this->post('/saved/1')->assertRedirect(route('login'));
        $this->delete('/saved/1')->assertRedirect(route('login'));
    }

    public function test_user_can_save_once_and_remove_a_public_place(): void
    {
        $user = User::factory()->create();
        $place = $this->saveablePlace();
        $this->actingAs($user)->get('/saved')->assertOk()->assertSee('Chưa có địa điểm đã lưu');
        $this->post("/saved/{$place->id}")->assertRedirect(route('account.saved'));
        $this->post("/saved/{$place->id}")->assertRedirect(route('account.saved'));
        $this->assertDatabaseCount('dia_diem_da_luu', 1);
        $this->get('/saved')->assertOk()->assertSee($place->name);
        $this->delete("/saved/{$place->id}")->assertRedirect(route('account.saved'));
        $this->assertDatabaseCount('dia_diem_da_luu', 0);
    }

    public function test_saved_places_are_private_to_each_account(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $place = $this->saveablePlace();
        $owner->savedPlaces()->attach($place);
        $this->actingAs($other)->get('/saved')->assertOk()->assertDontSee($place->name);
        $this->delete("/saved/{$place->id}")->assertRedirect(route('account.saved'));
        $this->assertDatabaseHas('dia_diem_da_luu', ['user_id' => $owner->id, 'place_id' => $place->id]);
    }

    public function test_unavailable_places_cannot_be_saved_or_shown_in_saved_list(): void
    {
        $user = User::factory()->create();
        $place = $this->saveablePlace();
        $user->savedPlaces()->attach($place);
        foreach ([['is_public' => false], ['status' => 'pending'], ['latitude' => 10.8]] as $changes) {
            $place->forceFill(array_merge(['is_public' => true, 'status' => 'approved', 'latitude' => 9.934], $changes))->save();
            $this->actingAs($user)->post("/saved/{$place->id}")->assertNotFound();
            $this->get('/saved')->assertOk()->assertDontSee($place->name);
        }
        $place->forceFill(['latitude' => 9.934])->save();
        $place->category->update(['is_active' => false]);
        $this->post("/saved/{$place->id}")->assertNotFound();
        $this->get('/saved')->assertOk()->assertDontSee($place->name);
        $place->delete();
        $this->delete("/saved/{$place->id}")->assertRedirect(route('account.saved'));
        $this->assertDatabaseCount('dia_diem_da_luu', 0);
    }
}
