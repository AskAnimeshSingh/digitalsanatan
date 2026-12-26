<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Darshans extends Resource
{
    public string $model = Models\Darshan::class;

    public string $title = 'Daily Darshan';

    public string $singular = 'Darshan';

    public string $group = 'Devotional';

    public string $icon = 'sun';

    public array $columns = ['image' => 'Image', 'date' => 'Date', 'title' => 'Title', 'deity.name' => 'Deity', 'is_active' => 'Active'];

    public array $search = ['title'];

    public array $with = ['deity'];

    public array $order = ['date', 'desc'];

    public function fields(?Model $record = null): array
    {
        return [
            F::date('date', 'Publish date')->required()->help('Future dates appear automatically on that day'), F::text('title')->required(),
            F::select('deity_id', 'Deity')->options(fn () => Models\Deity::orderBy('name')->pluck('name', 'id')->all()),
            F::select('temple_id', 'Temple')->options(fn () => Models\Temple::orderBy('name')->pluck('name', 'id')->all()),
            F::image('image'), F::url('video_url', 'Video (YouTube URL)'),
            F::textarea('message', 'Devotional message'), F::textarea('aarti'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }
}
