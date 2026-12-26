<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class KumbhDate extends BaseModel
{
    use FlushesPageCache;

    protected $casts = ['date' => 'date', 'is_verified' => 'boolean'];
}
