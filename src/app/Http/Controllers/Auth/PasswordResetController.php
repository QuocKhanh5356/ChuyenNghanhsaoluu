<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\SendPasswordResetLinkRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function send(SendPasswordResetLinkRequest $request): RedirectResponse
    {
        try {
            Password::broker()->sendResetLink(['email' => $request->validated('email'), 'is_active' => true]);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->withInput($request->safe()->only('email'))->with('status', 'Đã tiếp nhận yêu cầu. Nếu email thuộc tài khoản đang hoạt động, bạn sẽ nhận được liên kết đặt lại mật khẩu. Vui lòng kiểm tra cả thư rác.');
    }

    public function edit(Request $request, string $token): View
    {
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:254']]);

        return view('auth.reset-password', ['token' => $token, 'email' => $data['email']]);
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $credentials = array_merge($request->validated(), ['is_active' => true]);
        $status = DB::transaction(function () use ($credentials): string {
            $locked = User::where('email', $credentials['email'])->lockForUpdate()->first();
            if (! $locked || ! $locked->is_active) {
                return Password::INVALID_USER;
            }

            return Password::broker()->reset($credentials, function (User $user, string $password): void {
                $user->password = Hash::make($password);
                $user->remember_token = Str::random(60);
                $user->auth_version = (int) $user->auth_version + 1;
                $user->save();
                event(new PasswordReset($user));
            });
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->safe()->only('email'))->withErrors(['email' => 'Liên kết không hợp lệ, đã hết hạn hoặc đã sử dụng. Vui lòng yêu cầu liên kết mới.']);
        }

        return to_route('login')->with('status', 'Đã đặt lại mật khẩu. Bạn có thể đăng nhập bằng mật khẩu mới.');
    }
}
