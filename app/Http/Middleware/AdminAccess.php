<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class AdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        if (! $user->is_staff || ! $user->is_active) {
            return redirect()->route('admin.login');
        }

        $allowed = array_filter(array_map('trim', explode(',', (string) setting('security.admin_ips'))));
        abort_if($allowed && ! IpUtils::checkIp((string) $request->ip(), $allowed), 403, 'Admin access is restricted from this network.');

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
