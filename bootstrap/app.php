<?php

use App\Http\Middleware as M;
use App\Models\Redirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [M\Localize::class, M\SecurityHeaders::class, M\EnsureActive::class]);
        $middleware->alias([
            'admin' => M\AdminAccess::class,
            'maintenance' => M\Maintenance::class,
            'track' => M\TrackVisit::class,
            'page.cache' => M\CachePage::class,
        ]);
        // A changed password signs out every other session of that account.
        $middleware->authenticateSessions();
        $middleware->preventRequestForgery(except: ['webhooks/razorpay']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Set TRUSTED_PROXIES behind a load balancer or CDN.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'webhooks/*') || $request->expectsJson(),
        );
        // Redirect manager: consulted only when a URL would otherwise be a 404.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET')) {
                return null;
            }
            try {
                $redirect = Redirect::where('is_active', true)->where('from_path', '/'.trim($request->path(), '/'))->first();
            } catch (Throwable) {
                return null;
            }
            if (! $redirect) {
                return null;
            }
            $redirect->increment('hits');

            return redirect()->to($redirect->to_url, $redirect->code);
        });
    })->create();
