<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\SoftDeletes;

class YatraPackage extends BaseModel
{
    use FlushesPageCache;
    use HasSeo;
    use SoftDeletes;
}
