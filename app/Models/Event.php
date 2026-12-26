<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends BaseModel
{
    use FlushesPageCache;
    use HasSeo;
    use SoftDeletes;

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_online' => 'boolean', 'registration_open' => 'boolean', 'in_kumbh' => 'boolean', 'is_active' => 'boolean', 'fee' => 'decimal:2'];

    public function temple()
    {
        return $this->belongsTo(Temple::class);
    }

    public function registrations()
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function scopeUpcoming($q)
    {
        return $q->where('is_active', true)->where('starts_at', '>=', today())->orderBy('starts_at');
    }
}
