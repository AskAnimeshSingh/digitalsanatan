<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Banners extends Resource
{
    public string $model = Models\Banner::class;

    public string $title = 'Banners';

    public string $singular = 'Banner';

    public string $group = 'Website';

    public string $icon = 'image';

    public array $columns = ['image' => 'Image', 'title' => 'Title', 'starts_at' => 'From', 'ends_at' => 'To', 'sort_order' => 'Order', 'is_active' => 'Active'];

    public array $search = ['title'];

    public array $order = ['sort_order', 'asc'];

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title')->required(), F::text('subtitle'), F::image('image', 'Desktop image (1600x700)'), F::image('mobile_image', 'Mobile image (800x1000)'),
            F::text('button_label'), F::url('button_url'), F::datetime('starts_at'), F::datetime('ends_at'),
            F::number('sort_order')->default(0), F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['sort_order'] ??= 0;
    }
}
