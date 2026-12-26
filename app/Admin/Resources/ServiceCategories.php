<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class ServiceCategories extends Resource
{
    public string $model = Models\ServiceCategory::class;

    public string $title = 'Seva Categories';

    public string $singular = 'Category';

    public string $group = 'Temples & Seva';

    public string $icon = 'tags';

    public array $columns = ['name' => 'Name', 'type' => 'Type', 'sort_order' => 'Order'];

    public array $search = ['name'];

    public array $order = ['sort_order', 'asc'];

    public function filters(): array
    {
        return ['type' => Models\Service::TYPES];
    }

    public function fields(?Model $record = null): array
    {
        return [F::select('type')->options(Models\Service::TYPES)->required(), F::text('name')->required(), F::slug('slug'), F::number('sort_order')->default(0)];
    }
}
