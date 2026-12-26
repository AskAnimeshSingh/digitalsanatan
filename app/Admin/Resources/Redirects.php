<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Redirects extends Resource
{
    public string $model = Models\Redirect::class;

    public string $title = 'Redirects';

    public string $singular = 'Redirect';

    public string $group = 'SEO';

    public string $icon = 'corner-up-right';

    public array $columns = ['from_path' => 'From', 'to_url' => 'To', 'code' => 'Code', 'hits' => 'Hits', 'is_active' => 'Active'];

    public array $search = ['from_path', 'to_url'];

    public function fields(?Model $record = null): array
    {
        return [
            F::text('from_path', 'Old path')->required()->help('e.g. /old-page'), F::url('to_url', 'New URL')->required(),
            F::select('code')->options([301 => '301 Permanent', 302 => '302 Temporary'])->required()->default(301),
            F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['from_path'] = '/'.trim($data['from_path'], '/');
    }
}
