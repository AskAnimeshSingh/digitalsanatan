<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Temple extends BaseModel
{
    use FlushesPageCache;
    use HasSeo;
    use SoftDeletes;

    protected $casts = ['gallery' => 'array', 'is_featured' => 'boolean', 'in_kumbh' => 'boolean', 'is_active' => 'boolean'];

    public function category()
    {
        return $this->belongsTo(TempleCategory::class, 'temple_category_id');
    }

    public function deity()
    {
        return $this->belongsTo(Deity::class);
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
