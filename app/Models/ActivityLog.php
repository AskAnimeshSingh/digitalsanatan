<?php

namespace App\Models;

class ActivityLog extends BaseModel
{
    protected $casts = ['changes' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
