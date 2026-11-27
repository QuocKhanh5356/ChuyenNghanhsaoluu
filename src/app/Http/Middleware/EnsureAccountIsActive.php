<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();
        if ($user) {
            if (! $user->is_active) {
                return $this->deny($request, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            }
            // Cookie nhớ đăng nhập hợp lệ đã qua kiểm tra remember_token trong SessionGuard.
            // Token này được đổi mỗi lần khóa/mở khóa nên cookie cũ không thể tự đăng nhập lại.
            if ($guard->viaRemember()) {
                $request->session()->put('auth_version', (int) $user->auth_version);
            }
            $sessionVersion = $request->session()->get('auth_version', 0);
            if (! is_int($sessionVersion) || $sessionVersion !== (int) $user->auth_version) {
                return $this->deny($request, 'Phiên đăng nhập đã bị thu hồi. Vui lòng đăng nhập lại.');
            }
        }

        return $next($request);
    }

    private function deny(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return to_route('login')->withErrors(['email' => $message]);
    }
}
