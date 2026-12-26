<?php

use App\Support\Settings;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('money')) {
    /** Indian digit grouping: 1,23,456.50 */
    function money(float|int|string|null $amount): string
    {
        [$int, $dec] = explode('.', number_format(abs((float) $amount), 2, '.', ''));
        $last = substr($int, -3);
        $rest = substr($int, 0, -3);
        if ($rest !== '') {
            $last = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last;
        }

        return ((float) $amount < 0 ? '-' : '').'₹'.$last.($dec === '00' ? '' : '.'.$dec);
    }
}

if (! function_exists('media_url')) {
    function media_url(?string $path, ?string $fallback = null): ?string
    {
        if (blank($path)) {
            return $fallback ? asset($fallback) : null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return asset(str_starts_with($path, 'images/') ? $path : 'uploads/'.$path);
    }
}

if (! function_exists('brand_logo')) {
    function brand_logo(string $variant = 'logo'): string
    {
        return media_url(setting('brand.'.$variant), 'images/brand/'.($variant === 'favicon' ? 'favicon.png' : 'logo.webp'));
    }
}

if (! function_exists('site_name')) {
    function site_name(): string
    {
        return setting('site.name', 'Sanatan Mandir Foundation');
    }
}

if (! function_exists('embed_url')) {
    /** Turns a YouTube watch/short link into a privacy friendly embed URL. */
    function embed_url(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/|live/))([\w-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }

        return null;
    }
}
