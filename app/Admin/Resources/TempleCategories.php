<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class TempleCategories extends Resource
{
    public string $model = Models\TempleCategory::class;

    public string $title = 'Temple Categories';

    public string $singular = 'Category';

    public string $group = 'Temples & Seva';

    public string $icon = 'tags';

    public array $columns = ['name' => 'Name', 'slug' => 'Slug'];

    public array $search = ['name'];

    public function fields(?Model $record = null): array
    {
        return [F::text('name')->required(), F::slug('slug')];
    }
}
