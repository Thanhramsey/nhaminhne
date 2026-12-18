<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class RequirePasswordChange
{
    public function handle(Request $r, Closure $next)
    {
        if ($r->user()) {
            $state = DB::table('users')->where('id', $r->user()->id)->first(['deleted_at', 'account_session_version']);
            if (! $state || $state->deleted_at !== null || (int) $r->session()->get('account_session_version', 0) !== (int) $state->account_session_version) {
                Auth::guard('web')->logout();
                $r->session()->invalidate();
                $r->session()->regenerateToken();
                return response()->json(['message' => 'Phiên đăng nhập không còn hiệu lực. Vui lòng đăng nhập lại.'], 401)->header('Cache-Control', 'private, no-store');
            }
        }
        if ($r->user()?->must_change_password && ! $r->is('api/v1/me', 'api/v1/me/password', 'api/v1/logout')) {
            return response()->json(['message' => 'Cần đổi mật khẩu ban đầu trước khi tiếp tục.', 'code' => 'password_change_required'], 423);
        }

        return $next($r);
    }
}
