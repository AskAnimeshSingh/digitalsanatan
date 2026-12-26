<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

/** Optional extra offering that a devotee can add to a booking. */
class ServiceAddon extends BaseModel
{
    use FlushesPageCache;

    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];
}
