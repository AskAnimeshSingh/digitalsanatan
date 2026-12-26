<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class KumbhUpdate extends BaseModel
{
    use FlushesPageCache;

    public const TYPES = ['update' => 'Event Update', 'announcement' => 'Religious Announcement', 'notice' => 'Important Notice', 'schedule' => 'Schedule Change', 'travel' => 'Travel Advisory', 'accommodation' => 'Accommodation', 'emergency' => 'Emergency Contact'];

    protected $casts = ['published_at' => 'datetime', 'is_active' => 'boolean'];

    public function scopeLive($q)
    {
        return $q->where('is_active', true)->where('published_at', '<=', now())->latest('published_at');
    }
}
