<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class KumbhRegistration extends BaseModel
{
    /** Mirrors the column defaults so a freshly created model is complete. */
    protected $attributes = ['status' => 'new', 'amount' => 0];

    use SoftDeletes;

    public const ARRIVAL_MODES = ['train' => 'Train', 'road' => 'Road (car / bus)', 'air' => 'Flight (Dehradun)', 'undecided' => 'Not decided'];

    public const LANGUAGES = ['Hindi', 'English', 'Marathi', 'Gujarati', 'Bengali', 'Tamil', 'Telugu', 'Kannada', 'Nepali'];

    protected $casts = ['visit_date' => 'date', 'needs_accommodation' => 'boolean', 'needs_travel' => 'boolean', 'needs_protocol' => 'boolean', 'needs_wheelchair' => 'boolean', 'amount' => 'decimal:2'];

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /** Protocol charge state for the admin list. */
    public function getPaymentStateAttribute(): ?string
    {
        if ((float) $this->amount <= 0) {
            return null;
        }
        $paid = $this->payments->contains(fn ($p) => $p->status === 'paid');

        return money($this->amount).($paid ? ' received' : ' pending');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
