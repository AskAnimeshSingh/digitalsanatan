<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Articles extends Resource
{
    public string $model = Models\Article::class;

    public string $title = 'Sacred Library';

    public string $singular = 'Article';

    public string $group = 'Devotional';

    public string $icon = 'book-open';

    public array $columns = ['image' => 'Image', 'title' => 'Title', 'category' => 'Category', 'is_featured' => 'Featured', 'is_active' => 'Active'];

    public array $search = ['title', 'title_hi'];

    public bool $seo = true;

    public function filters(): array
    {
        return ['category' => Models\Article::CATEGORIES];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title', 'Title (English)')->required(), F::text('title_hi', 'Title (Hindi)'), F::slug('slug'),
            F::select('category')->options(Models\Article::CATEGORIES)->required(), F::textarea('excerpt')->rules('max:500'),
            F::richtext('body', 'Content (English)'), F::richtext('body_hi', 'Content (Hindi)'),
            F::image('image'), F::audio('audio', 'Audio (MP3)'), F::url('video_url', 'Video (YouTube URL)'),
            F::checkbox('is_featured', 'Featured'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }
}
