<?php

namespace App\Models;

class Receipt extends BaseModel
{
    protected $casts = ['data' => 'array', 'emailed_at' => 'datetime'];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
