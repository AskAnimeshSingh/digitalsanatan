<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Full page cache for guests. The only per visitor value, the CSRF token, is swapped on the way out. */
class CachePage
{
    private const TOKEN = '__CSRF_TOKEN__';

    private const ALLOWED_QUERY = ['page', 'q', 'state', 'city', 'deity', 'category', 'temple', 'type', 'month', 'album'];

    public function handle(Request $request, Closure $next)
    {
        $ttl = (int) config('app.page_cache_ttl', 300);
        $session = $request->session();

        if ($ttl <= 0 || ! $request->isMethod('GET') || $request->user() || $request->expectsJson()
            || $session->has('status') || $session->has('errors') || $session->has('_old_input')
            || array_diff(array_keys($request->query()), self::ALLOWED_QUERY) || strlen((string) $request->getQueryString()) > 120) {
            return $next($request);
        }

        $key = 'page:'.PageCache::version().':'.sha1(app()->getLocale().'|'.$request->fullUrl());
        if ($html = Cache::get($key)) {
            return response(str_replace(self::TOKEN, csrf_token(), $html))->header('X-Page-Cache', 'HIT');
        }

        $response = $next($request);
        if ($response->getStatusCode() === 200 && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html') && is_string($response->getContent())) {
            Cache::put($key, str_replace(csrf_token(), self::TOKEN, $response->getContent()), $ttl);
        }

        return $response;
    }
}
