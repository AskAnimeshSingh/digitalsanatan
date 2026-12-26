<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DonationCampaign extends BaseModel
{
    use FlushesPageCache;
    use HasSeo;
    use SoftDeletes;

    protected $casts = ['suggested_amounts' => 'array', 'starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean', 'is_featured' => 'boolean'];

    public function donations()
    {
        return $this->hasMany(Donation::class);
    }

    public function scopeOpen($q)
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_on')->orWhere('starts_on', '<=', today()))
            ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', today()));
    }

    public function scopeWithRaised($q)
    {
        return $q->withSum(['donations as raised' => fn ($d) => $d->where('status', 'paid')], 'amount');
    }

    public function isOpen(): bool
    {
        return static::open()->whereKey($this->id)->exists();
    }
}
