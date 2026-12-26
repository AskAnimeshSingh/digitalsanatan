<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends BaseModel
{
    /** Mirrors the column defaults so a freshly created model is complete. */
    protected $attributes = ['status' => 'pending_payment'];

    use SoftDeletes;

    public const STATUSES = [
        'pending_payment' => 'Pending Payment', 'payment_successful' => 'Payment Successful', 'confirmed' => 'Confirmed',
        'assigned' => 'Assigned', 'scheduled' => 'Scheduled', 'in_progress' => 'In Progress', 'completed' => 'Completed',
        'video_uploaded' => 'Video Uploaded', 'prasad_dispatched' => 'Prasad Dispatched', 'cancelled' => 'Cancelled',
        'refund_initiated' => 'Refund Initiated', 'refunded' => 'Refunded',
    ];

    protected $casts = ['addons' => 'array', 'family_members' => 'array', 'booking_date' => 'date', 'dob' => 'date', 'amount' => 'decimal:2'];

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function package()
    {
        return $this->belongsTo(ServicePackage::class, 'service_package_id')->withTrashed();
    }

    public function slot()
    {
        return $this->belongsTo(ServiceSlot::class, 'service_slot_id');
    }

    public function temple()
    {
        return $this->belongsTo(Temple::class)->withTrashed();
    }

    public function priest()
    {
        return $this->belongsTo(Priest::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function histories()
    {
        return $this->hasMany(BookingStatusHistory::class)->latest()->latest('id');
    }

    public function media()
    {
        return $this->hasMany(BookingMedia::class);
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function familySummary(): string
    {
        return collect($this->family_members)->map(fn ($m) => is_array($m)
            ? $m['name'].(($extra = implode(', ', array_filter([$m['gotra'] ?? null, $m['gender'] ?? null]))) ? " ($extra)" : '')
            : $m)->implode('; ');
    }

    public function addonSummary(): string
    {
        return collect($this->addons)->map(fn ($a) => $a['name'].' '.money($a['price']))->implode(', ');
    }
}
