<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Aggregated, anonymous analytics: daily counters only. No IP or identity is stored. */
class TrackVisit
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    /** Runs after the response is sent, so visitors never wait for it. */
    public function terminate(Request $request, $response): void
    {
        $agent = (string) $request->userAgent();
        if (! $request->isMethod('GET') || $request->expectsJson() || $response->getStatusCode() !== 200
            || $agent === '' || preg_match('/bot|crawl|spider|slurp|preview|curl|wget/i', $agent)
            || $request->is('payment/*', 'account*', 'me/*', 'checkout/*')) {
            return;
        }

        try {
            $today = now()->toDateString();
            // Daily rotating hash kept only in cache, used to count a visitor once.
            $visitor = hash_hmac('sha256', $request->ip().'|'.$agent.'|'.$today, config('app.key'));
            $new = Cache::add('visitor:'.$visitor, 1, now()->endOfDay());

            $bucket = Cache::get('active_visitors', []);
            $limit = now()->subMinutes(5)->timestamp;
            $bucket = array_filter($bucket, fn ($t) => $t > $limit);
            $bucket[substr($visitor, 0, 16)] = now()->timestamp;
            Cache::put('active_visitors', array_slice($bucket, -20000, null, true), 600);

            $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            $source = ! $host || $host === $request->getHost() ? ($host ? 'internal' : 'direct') : mb_substr(preg_replace('/^www\./', '', $host), 0, 60);
            $device = preg_match('/ipad|tablet/i', $agent) ? 'tablet' : (preg_match('/mobi|android|iphone/i', $agent) ? 'mobile' : 'desktop');

            DB::statement(
                'INSERT INTO page_stats (date, path, device, source, views, visitors) VALUES (?, ?, ?, ?, 1, ?) ON DUPLICATE KEY UPDATE views = views + 1, visitors = visitors + VALUES(visitors)',
                [$today, mb_substr('/'.ltrim($request->path(), '/'), 0, 190), $device, $source, $new ? 1 : 0]
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}
