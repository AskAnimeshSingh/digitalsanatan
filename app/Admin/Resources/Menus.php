<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Menus extends Resource
{
    public const LOCATIONS = ['header' => 'Header', 'footer_1' => 'Footer column 1', 'footer_2' => 'Footer column 2', 'footer_3' => 'Footer column 3'];

    public string $model = Models\MenuItem::class;

    public string $title = 'Menus & Footer';

    public string $singular = 'Menu item';

    public string $group = 'Website';

    public string $icon = 'menu';

    public array $columns = ['location' => 'Location', 'label' => 'Label', 'url' => 'URL', 'sort_order' => 'Order', 'is_active' => 'Active'];

    public array $search = ['label', 'url'];

    public array $order = ['sort_order', 'asc'];

    public function filters(): array
    {
        return ['location' => self::LOCATIONS];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::select('location')->options(self::LOCATIONS)->required(),
            F::select('parent_id', 'Parent item')->options(fn () => Models\MenuItem::whereNull('parent_id')->where('location', 'header')->pluck('label', 'id')->all()),
            F::text('label')->required(), F::url('url')->required()->help('e.g. /temples or https://...'),
            F::number('sort_order')->default(0), F::checkbox('highlight', 'Highlight'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['sort_order'] ??= 0;
        if ($record->exists && (int) ($data['parent_id'] ?? 0) === $record->id) {
            $data['parent_id'] = null;
        }
    }
}
