<?php

namespace App\Models;

class EventRegistration extends BaseModel
{
    public function event()
    {
        return $this->belongsTo(Event::class)->withTrashed();
    }

    public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
