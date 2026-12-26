<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class KumbhUpdates extends Resource
{
    public string $model = Models\KumbhUpdate::class;

    public string $title = 'Live Updates & Advisories';

    public string $singular = 'Update';

    public string $group = 'Ardh Kumbh 2027';

    public string $icon = 'radio';

    public array $columns = ['type' => 'Type', 'title' => 'Title', 'published_at' => 'Published', 'is_active' => 'Active'];

    public array $search = ['title'];

    public function filters(): array
    {
        return ['type' => Models\KumbhUpdate::TYPES];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::select('type')->options(Models\KumbhUpdate::TYPES)->required(), F::text('title')->required(),
            F::richtext('body'), F::url('source_url', 'Official source URL'),
            F::datetime('published_at', 'Publish at')->default(now()), F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['published_at'] ??= now();
    }
}
