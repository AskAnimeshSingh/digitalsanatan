<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Enquiry extends BaseModel
{
    /** Mirrors the column defaults so a freshly created model is complete. */
    protected $attributes = ['status' => 'new'];

    use SoftDeletes;

    public const TYPES = ['contact' => 'Contact', 'callback' => 'Callback', 'yatra' => 'Tirth Yatra', 'volunteer' => 'Volunteer', 'priest' => 'Priest Registration', 'donor' => 'Donor', 'support' => 'Support'];

    protected $casts = ['meta' => 'array'];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
