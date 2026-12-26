<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class Deity extends BaseModel
{
    use FlushesPageCache;

    public function temples()
    {
        return $this->hasMany(Temple::class);
    }
}
