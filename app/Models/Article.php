<?php

namespace App\Models;

use App\Models\Concerns\FlushesPageCache;
use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends BaseModel
{
    use FlushesPageCache;
    use HasSeo;
    use SoftDeletes;

    public const CATEGORIES = [
        'aarti' => 'Aarti', 'chalisa' => 'Chalisa', 'mantra' => 'Mantra', 'stotra' => 'Stotra', 'vrat-katha' => 'Vrat Katha',
        'stories' => 'Religious Stories', 'gita' => 'Bhagavad Gita', 'ramayana' => 'Ramayana', 'mahabharata' => 'Mahabharata',
        'dharma' => 'Sanatan Dharma Articles',
    ];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean'];
}
