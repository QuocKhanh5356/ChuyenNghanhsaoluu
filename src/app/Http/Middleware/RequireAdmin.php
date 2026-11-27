<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user('web')?->isAdmin(), 403, 'Bạn không có quyền truy cập trang quản trị.');

        return $next($request);
    }
}
