<?php

namespace App\Models;

class OtpCode extends BaseModel
{
    protected $casts = ['expires_at' => 'datetime'];
}
