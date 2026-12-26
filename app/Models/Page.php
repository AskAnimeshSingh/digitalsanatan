<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends BaseModel
{
    use FlushesPageCache;
    use HasSeo;
    use SoftDeletes;

    protected $casts = ['blocks' => 'array', 'publish_at' => 'datetime'];

    public function scopePublished($q)
    {
        return $q->where('status', 'published')->where(fn ($w) => $w->whereNull('publish_at')->orWhere('publish_at', '<=', now()));
    }
}
