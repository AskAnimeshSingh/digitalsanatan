<?php

namespace App\Models;

class Translation extends BaseModel
{
    protected $casts = ['is_done' => 'boolean', 'is_manual' => 'boolean'];
}
