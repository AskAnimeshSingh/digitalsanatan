<?php

namespace App\Models;

class BookingStatusHistory extends BaseModel
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
