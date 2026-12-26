<?php

namespace App\Models\Concerns;

use App\Support\PageCache;

trait FlushesPageCache
{
    public static function bootFlushesPageCache(): void
    {
        static::saved(fn () => PageCache::flush());
        static::deleted(fn () => PageCache::flush());
    }
}
