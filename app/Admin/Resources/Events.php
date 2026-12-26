<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Events extends Resource
{
    public string $model = Models\Event::class;

    public string $title = 'Events & Festivals';

    public string $singular = 'Event';

    public string $group = 'Events';

    public string $icon = 'calendar-days';

    public array $columns = ['image' => 'Image', 'title' => 'Title', 'type' => 'Type', 'starts_at' => 'Starts', 'location' => 'Location', 'registration_open' => 'Registration', 'is_active' => 'Active'];

    public array $search = ['title', 'location'];

    public array $order = ['starts_at', 'desc'];

    public bool $seo = true;

    public function filters(): array
    {
        return ['type' => ['event' => 'Event', 'festival' => 'Festival']];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title')->required(), F::slug('slug'), F::select('type')->options(['event' => 'Event', 'festival' => 'Festival'])->required(),
            F::select('temple_id', 'Temple')->options(fn () => Models\Temple::orderBy('name')->pluck('name', 'id')->all()),
            F::datetime('starts_at')->required(), F::datetime('ends_at')->rules('after_or_equal:starts_at'),
            F::text('location'), F::checkbox('is_online', 'Online event'), F::url('stream_url', 'Live stream URL'),
            F::textarea('excerpt', 'Short description')->rules('max:500'), F::richtext('description'), F::image('image', 'Banner'),
            F::checkbox('registration_open', 'Accept registrations'), F::number('capacity')->rules('integer|min:1'),
            F::money('fee', 'Fee per person (₹, 0 = free)')->default(0),
            F::checkbox('in_kumbh', 'Show in Ardh Kumbh portal'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['fee'] ??= 0;
    }
}
