<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends BaseModel
{
    use FlushesPageCache;
    use HasSeo;
    use SoftDeletes;

    public const TYPES = ['puja' => 'Puja', 'chadhava' => 'Chadhava', 'kumbh' => 'Kumbh Seva'];

    protected $casts = [
        'gallery' => 'array', 'requires_date' => 'boolean', 'requires_slot' => 'boolean', 'allows_quantity' => 'boolean',
        'has_prasad' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean',
        'available_from' => 'date', 'available_until' => 'date',
    ];

    public function temple()
    {
        return $this->belongsTo(Temple::class);
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function packages()
    {
        return $this->hasMany(ServicePackage::class)->orderBy('sort_order')->orderBy('price');
    }

    public function activePackages()
    {
        return $this->packages()->where('is_active', true);
    }

    public function addons()
    {
        return $this->hasMany(ServiceAddon::class)->orderBy('sort_order')->orderBy('price');
    }

    public function activeAddons()
    {
        return $this->addons()->where('is_active', true);
    }

    public function slots()
    {
        return $this->hasMany(ServiceSlot::class)->where('is_active', true)->orderBy('start_time');
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopeOfType($q, string $type)
    {
        return $q->where('type', $type);
    }

    public function url(): string
    {
        return match ($this->type) {
            'chadhava' => route('chadhava.show', $this->slug),
            'kumbh' => route('kumbh.seva.show', $this->slug),
            default => route('pujas.show', $this->slug),
        };
    }
}
