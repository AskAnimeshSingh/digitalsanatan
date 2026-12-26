<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Donation extends BaseModel
{
    /** Mirrors the column defaults so a freshly created model is complete. */
    protected $attributes = ['status' => 'pending'];

    use SoftDeletes;

    protected $casts = ['pan' => 'encrypted', 'is_anonymous' => 'boolean', 'paid_at' => 'datetime', 'amount' => 'decimal:2'];

    protected $hidden = ['pan'];

    public function campaign()
    {
        return $this->belongsTo(DonationCampaign::class, 'donation_campaign_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
