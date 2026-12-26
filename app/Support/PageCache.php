<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Version-stamped page cache. Bumping the version invalidates every cached page
 * at once without needing cache tags (works with the file and redis drivers).
 */
class PageCache
{
    public static function version(): int
    {
        return (int) Cache::rememberForever('page_cache.version', fn () => 1);
    }

    public static function flush(): void
    {
        Cache::forever('page_cache.version', self::version() + 1);
        foreach (['layout.menus', 'layout.topbar'] as $key) {
            Cache::forget($key);
        }
    }
}
