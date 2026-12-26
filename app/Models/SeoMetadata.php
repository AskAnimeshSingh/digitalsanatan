<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;

class SeoMetadata extends BaseModel
{
    use FlushesPageCache;

    protected $table = 'seo_metadata';

    public function seoable()
    {
        return $this->morphTo();
    }
}
