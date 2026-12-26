<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class YatraPackages extends Resource
{
    public string $model = Models\YatraPackage::class;

    public string $title = 'Tirth Yatra';

    public string $singular = 'Package';

    public string $group = 'Devotional';

    public string $icon = 'map';

    public array $columns = ['image' => 'Image', 'title' => 'Title', 'destination' => 'Destination', 'duration' => 'Duration', 'starting_price' => 'From', 'is_active' => 'Active'];

    public array $search = ['title', 'destination'];

    public bool $seo = true;

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title')->required(), F::slug('slug'), F::text('destination')->required(), F::text('duration'),
            F::money('starting_price', 'Starting price (₹)'), F::textarea('excerpt')->rules('max:500'),
            F::richtext('description'), F::richtext('itinerary'), F::richtext('accommodation'), F::richtext('transport'),
            F::image('image'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }
}
