<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class ServiceSlot extends BaseModel
{
    use FlushesPageCache;

    protected $casts = ['date' => 'date:Y-m-d'];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
