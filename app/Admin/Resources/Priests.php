<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Priests extends Resource
{
    public string $model = Models\Priest::class;

    public string $title = 'Priests';

    public string $singular = 'Priest';

    public string $group = 'Temples & Seva';

    public string $icon = 'user-round';

    public array $columns = ['name' => 'Name', 'mobile' => 'Mobile', 'temple.name' => 'Temple', 'specialization' => 'Specialization', 'is_active' => 'Active'];

    public array $search = ['name', 'mobile'];

    public array $with = ['temple'];

    public function fields(?Model $record = null): array
    {
        return [
            F::text('name')->required(), F::text('mobile'),
            F::select('temple_id', 'Temple')->options(fn () => Models\Temple::orderBy('name')->pluck('name', 'id')->all()),
            F::text('specialization'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }
}
