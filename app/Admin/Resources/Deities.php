<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Deities extends Resource
{
    public string $model = Models\Deity::class;

    public string $title = 'Deities';

    public string $singular = 'Deity';

    public string $group = 'Temples & Seva';

    public string $icon = 'sparkles';

    public array $columns = ['image' => 'Image', 'name' => 'Name', 'name_hi' => 'Hindi name'];

    public array $search = ['name', 'name_hi'];

    public array $order = ['name', 'asc'];

    public function fields(?Model $record = null): array
    {
        return [F::text('name')->required(), F::text('name_hi', 'Hindi name'), F::slug('slug'), F::image('image')];
    }
}
