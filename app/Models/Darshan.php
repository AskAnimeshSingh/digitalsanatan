<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class Darshan extends BaseModel
{
    use FlushesPageCache;

    protected $casts = ['date' => 'date', 'is_active' => 'boolean'];

    public function deity()
    {
        return $this->belongsTo(Deity::class);
    }

    public function temple()
    {
        return $this->belongsTo(Temple::class);
    }

    public function scopePublished($q)
    {
        return $q->where('is_active', true)->where('date', '<=', today());
    }
}
