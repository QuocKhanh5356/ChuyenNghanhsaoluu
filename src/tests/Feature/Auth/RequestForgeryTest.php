<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

// Laravel bỏ qua CSRF trong test theo mặc định. Chỉ lớp test này bật kiểm tra thật.
class StrictRequestForgeryForTest extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}

class RequestForgeryTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(PreventRequestForgery::class, StrictRequestForgeryForTest::class);
    }

    public function test_tokenless_registration_is_rejected_without_creating_an_account(): void
    {
        $this->post('/register', [
            'name' => 'Nguyễn An', 'email' => 'an@example.com',
            'password' => 'Matkhau123', 'password_confirmation' => 'Matkhau123',
        ])->assertStatus(419);
        $this->assertDatabaseCount('nguoi_dung', 0);
    }

    public function test_login_with_incorrect_csrf_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->withSession(['_token' => 'expected-token'])->post('/login', [
            'email' => $user->email, 'password' => 'password', '_token' => 'wrong-token',
        ])->assertStatus(419);
        $this->assertGuest('web');
    }

    public function test_valid_csrf_token_allows_registration(): void
    {
        $this->withSession(['_token' => 'expected-token'])->post('/register', [
            'name' => 'Nguyễn An', 'email' => 'an@example.com',
            'password' => 'Matkhau123', 'password_confirmation' => 'Matkhau123',
            '_token' => 'expected-token',
        ])->assertRedirect(route('account.show'));
        $this->assertDatabaseCount('nguoi_dung', 1);
    }

    public function test_logout_without_csrf_is_rejected_and_preserves_authentication(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->post('/logout')->assertStatus(419);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_logout_with_valid_csrf_token_succeeds(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $this->withSession(['_token' => 'expected-token'])->post('/logout', ['_token' => 'expected-token'])
            ->assertRedirect(route('home'));
        $this->assertGuest('web');
    }
}
