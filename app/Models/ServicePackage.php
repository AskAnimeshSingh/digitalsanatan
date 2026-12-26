<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServicePackage extends BaseModel
{
    use FlushesPageCache;
    use SoftDeletes;

    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
