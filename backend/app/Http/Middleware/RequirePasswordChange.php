<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class RequirePasswordChange
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user()?->must_change_password && ! $r->is('api/v1/me', 'api/v1/me/password', 'api/v1/logout')) {
            return response()->json(['message' => 'Cần đổi mật khẩu ban đầu trước khi tiếp tục.', 'code' => 'password_change_required'], 423);
        }

        return $next($r);
    }
}
