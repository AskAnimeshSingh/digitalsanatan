<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Temples extends Resource
{
    public string $model = Models\Temple::class;

    public string $title = 'Temples';

    public string $singular = 'Temple';

    public string $group = 'Temples & Seva';

    public string $icon = 'landmark';

    public array $columns = ['image' => 'Image', 'name' => 'Name', 'city' => 'City', 'state' => 'State', 'deity.name' => 'Deity', 'is_featured' => 'Featured', 'is_active' => 'Active'];

    public array $search = ['name', 'city', 'state'];

    public array $with = ['deity'];

    public bool $seo = true;

    public function fields(?Model $record = null): array
    {
        return [
            F::text('name')->required(), F::slug('slug')->help('Leave empty to generate from the name'),
            F::select('temple_category_id', 'Category')->options(fn () => Models\TempleCategory::orderBy('name')->pluck('name', 'id')->all()),
            F::select('deity_id', 'Deity')->options(fn () => Models\Deity::orderBy('name')->pluck('name', 'id')->all()),
            F::text('city')->required(), F::text('state')->required(),
            F::text('address')->full(), F::text('latitude')->rules('numeric|between:-90,90'), F::text('longitude')->rules('numeric|between:-180,180'),
            F::textarea('excerpt', 'Short description')->rules('max:500'),
            F::richtext('history'), F::richtext('significance', 'Religious significance'),
            F::textarea('timings')->help('One line per timing, e.g. Morning Aarti: 05:00 AM'),
            F::text('phone'), F::email('email'),
            F::image('image', 'Main image'), F::url('video_url', 'Video (YouTube URL)'),
            F::gallery('gallery'),
            F::checkbox('is_featured', 'Featured'), F::checkbox('in_kumbh', 'Show in Ardh Kumbh portal'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }
}
