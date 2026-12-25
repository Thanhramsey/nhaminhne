<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        foreach (['X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'DENY', 'Referrer-Policy' => 'same-origin', 'Permissions-Policy' => 'geolocation=(self), microphone=(self), camera=(self), payment=()', 'Content-Security-Policy' => "frame-ancestors 'none'; base-uri 'self'; object-src 'none'"] as $name => $value) {
            $response->headers->set($name, $value);
        }
        if (($request->is('api/*') && ! ($request->routeIs('comics.page') && $response->isSuccessful())) || $request->is('sanctum/*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
