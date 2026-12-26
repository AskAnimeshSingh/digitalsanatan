<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

class Payment extends BaseModel
{
    /** Mirrors the column defaults so a freshly created model is complete. */
    protected $attributes = ['status' => 'created'];

    use HasUlids;

    /** The integer id stays the primary key; only public_id is a ULID. */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'datetime', 'reconciled_at' => 'datetime'];

    public function payable()
    {
        return $this->morphTo()->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function receipt()
    {
        return $this->hasOne(Receipt::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
