<?php

namespace App\Models;

class Refund extends BaseModel
{
    protected $casts = ['amount' => 'decimal:2'];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
