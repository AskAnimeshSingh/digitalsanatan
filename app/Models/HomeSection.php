<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class HomeSection extends BaseModel
{
    use FlushesPageCache;

    protected $casts = ['is_active' => 'boolean'];
}
