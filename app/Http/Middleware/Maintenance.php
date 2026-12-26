<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Maintenance
{
    public function handle(Request $request, Closure $next)
    {
        if (setting('system.maintenance') === '1' && ! $request->user()?->is_staff
            && ! $request->is('admin*', 'login', 'logout', 'otp*', 'webhooks/*')) {
            return response()->view('errors.503', ['message' => setting('system.maintenance_message')], 503)->header('Retry-After', '3600');
        }

        return $next($request);
    }
}
