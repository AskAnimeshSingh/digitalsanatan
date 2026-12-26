<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class MenuItem extends BaseModel
{
    use FlushesPageCache;

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->where('is_active', true)->orderBy('sort_order');
    }
}
