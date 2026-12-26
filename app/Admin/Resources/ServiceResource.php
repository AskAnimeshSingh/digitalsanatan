<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class ServiceResource extends Resource
{
    public string $model = Models\Service::class;

    public string $group = 'Temples & Seva';

    public array $columns = ['image' => 'Image', 'title' => 'Title', 'temple.name' => 'Temple', 'packages_min_price' => 'From', 'is_featured' => 'Featured', 'is_active' => 'Active'];

    public array $search = ['title'];

    public array $with = ['temple'];

    public bool $seo = true;

    abstract protected function type(): string;

    public function query(): Builder
    {
        return parent::query()->where('type', $this->type())->withMin('packages', 'price');
    }

    public function authorizeRecord(Model $record): void
    {
        abort_unless($record->type === $this->type(), 404);
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['type'] = $this->type();
        $data['advance_days'] ??= 1;
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title')->required(), F::slug('slug'),
            F::select('temple_id', 'Temple')->options(fn () => Models\Temple::orderBy('name')->pluck('name', 'id')->all()),
            F::select('service_category_id', 'Category')->options(fn () => Models\ServiceCategory::where('type', $this->type())->orderBy('name')->pluck('name', 'id')->all()),
            F::textarea('excerpt', 'Short description')->rules('max:500'),
            F::richtext('description'), F::richtext('benefits'), F::richtext('rituals'),
            F::image('image', 'Main image'), F::text('duration')->help('e.g. 45 minutes'),
            F::gallery('gallery'),
            F::repeater('packages', 'Packages and pricing')->sub([
                F::text('name')->required(), F::money('price', 'Price (₹)')->required()->rules('min:1'),
                F::number('min_members', 'Devotees from')->default(1)->rules('integer|min:1'), F::number('max_members', 'Devotees allowed')->default(1)->rules('integer|min:1'),
                F::text('description')->help('What is included, separated by commas'), F::checkbox('is_active', 'Active')->default(true),
            ]),
            F::repeater('addons', 'Extra offerings (optional add-ons)')->sub([
                F::text('name')->required(), F::money('price', 'Price (₹)')->required()->rules('min:1'),
                F::text('description'), F::checkbox('is_active', 'Active')->default(true),
            ]),
            F::checkbox('requires_date', 'Devotee picks a date')->default(true),
            F::number('advance_days', 'Minimum days in advance')->default(1)->rules('integer|max:365'),
            F::date('available_from'), F::date('available_until'),
            F::number('daily_limit', 'Bookings per day limit')->rules('integer|min:1'),
            F::checkbox('requires_slot', 'Devotee picks a time slot'),
            F::repeater('slots', 'Time slots')->sub([
                F::date('date', 'Date (blank = daily)'), F::time('start_time', 'Start')->required(), F::time('end_time', 'End'),
                F::number('capacity')->default(10)->rules('integer|min:1'), F::checkbox('is_active', 'Active')->default(true),
            ]),
            F::checkbox('allows_quantity', 'Allow quantity selection'), F::checkbox('has_prasad', 'Prasad delivery (ask address)'),
            F::checkbox('is_featured', 'Featured'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }
}
