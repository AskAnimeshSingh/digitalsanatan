<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Testimonials extends Resource
{
    public string $model = Models\Testimonial::class;

    public string $title = 'Testimonials';

    public string $singular = 'Testimonial';

    public string $group = 'Website';

    public string $icon = 'quote';

    public array $columns = ['photo' => 'Photo', 'name' => 'Name', 'city' => 'City', 'rating' => 'Rating', 'is_active' => 'Active'];

    public array $search = ['name', 'city'];

    public function fields(?Model $record = null): array
    {
        return [
            F::text('name')->required(), F::text('city'), F::textarea('message')->required(),
            F::number('rating')->default(5)->rules('integer|between:1,5'), F::image('photo'),
            F::number('sort_order')->default(0), F::checkbox('is_active', 'Active')->default(true)->help('Publish only genuine testimonials shared with consent'),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['sort_order'] ??= 0;
        $data['rating'] ??= 5;
    }
}
