<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($proxy = config('app.trusted_proxy_ip')) {
            TrustProxies::at($proxy);
            TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_PROTO);
        }
        ResetPassword::toMailUsing(function (object $user, string $token): MailMessage {
            $url = rtrim(config('app.url'), '/').route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false);

            return (new MailMessage)->subject('Đặt lại mật khẩu StartMap')->greeting('Xin chào!')
                ->line('StartMap đã nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.')
                ->action('Đặt lại mật khẩu', $url)
                ->line('Liên kết có hiệu lực trong '.config('auth.passwords.users.expire').' phút và chỉ dùng được một lần.')
                ->line('Nếu bạn không yêu cầu thay đổi mật khẩu, hãy bỏ qua email này.')->salutation('StartMap');
        });
    }
}
