<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

class PasswordResetTest extends AuthTestCase
{
    public function test_guest_can_view_forgot_and_reset_forms(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Gửi liên kết đặt lại mật khẩu');
        $this->get('/reset-password/token123?email=user%40example.com')->assertOk()->assertSee('Lưu mật khẩu mới');
    }

    public function test_reset_request_does_not_disclose_whether_account_exists_and_token_is_hashed(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'user@example.com']);
        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => ' USER@EXAMPLE.COM ']);
        $known->assertRedirect('/forgot-password')->assertSessionHas('status');
        $message = session('status');
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user): bool {
            $stored = DB::table('ma_dat_lai_mat_khau')->where('email', $user->email)->value('token');
            $this->assertNotSame($notification->token, $stored);
            $this->assertTrue(Hash::check($notification->token, $stored));

            return true;
        });
        $this->post('/forgot-password', ['email' => 'missing@example.com'])->assertSessionHas('status', $message);
        Notification::assertCount(1);
    }

    public function test_locked_account_does_not_receive_a_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => false]);
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertNothingSent();
        $this->assertDatabaseCount('ma_dat_lai_mat_khau', 0);
    }

    public function test_valid_reset_accepts_numeric_password_revokes_old_sessions_and_cannot_be_reused(): void
    {
        $user = User::factory()->create(['auth_version' => 7, 'remember_token' => 'old-token']);
        $token = Password::broker()->createToken($user);
        $data = ['email' => $user->email, 'token' => $token, 'password' => '88888888', 'password_confirmation' => '88888888'];
        $this->post('/reset-password', $data)->assertRedirect(route('login'))->assertSessionHas('status');
        $this->assertTrue(Hash::check('88888888', $user->fresh()->password));
        $this->assertSame(8, $user->fresh()->auth_version);
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
        $this->assertDatabaseCount('ma_dat_lai_mat_khau', 0);
        $this->assertGuest();
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_expired_or_mismatched_tokens_cannot_change_password(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $original = $user->password;
        $token = Password::broker()->createToken($user);
        $data = ['email' => $other->email, 'token' => $token, 'password' => '88888888', 'password_confirmation' => '88888888'];
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->travel(61)->minutes();
        $this->post('/reset-password', array_merge($data, ['email' => $user->email]))->assertSessionHasErrors('email');
        $this->assertSame($original, $user->fresh()->password);
    }

    public function test_short_or_unconfirmed_password_is_rejected_without_consuming_token(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);
        $this->post('/reset-password', ['email' => $user->email, 'token' => $token, 'password' => '1234567', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Password::broker()->tokenExists($user, $token));
    }

    public function test_reset_notification_uses_trusted_configured_url_and_vietnamese_content(): void
    {
        config(['app.url' => 'https://startmap.example']);
        $user = User::factory()->create();
        $mail = (new ResetPassword('token123'))->toMail($user);
        $this->assertSame('Đặt lại mật khẩu StartMap', $mail->subject);
        $this->assertStringStartsWith('https://startmap.example/reset-password/token123?', $mail->actionUrl);
        $this->assertStringContainsString('email=', $mail->actionUrl);
    }
}
