<?php

namespace App\Http\Middleware;

use App\Services\I18n\HtmlTranslator;
use Closure;
use Illuminate\Http\Request;

/** Serves the page in the visitor's language. Runs outside the page cache, which stays in one language. */
class Localize
{
    public const LOCALES = ['en' => 'English', 'hi' => 'हिन्दी'];

    public function __construct(private HtmlTranslator $translator) {}

    public function handle(Request $request, Closure $next)
    {
        $locale = (string) $request->cookie('lang', 'en');
        app()->setLocale(isset(self::LOCALES[$locale]) ? $locale : 'en');

        $response = $next($request);

        $content = method_exists($response, 'getContent') ? $response->getContent() : null;
        if (is_string($content) && str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            $content = $this->translator->translate($content);
            if (app()->getLocale() === 'hi') {
                $content = preg_replace('~<html lang="en"~', '<html lang="hi"', $content, 1);
            }
            // Keep the view attached: tests and error handling read it from the response.
            $original = $response->original ?? null;
            $response->setContent($content);
            if ($original !== null) {
                $response->original = $original;
            }
        }

        return $response;
    }
}
