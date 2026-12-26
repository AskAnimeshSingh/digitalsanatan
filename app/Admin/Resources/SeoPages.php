<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Admin\SeoFields;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class SeoPages extends Resource
{
    public string $model = Models\SeoMetadata::class;

    public string $title = 'SEO for Listing Pages';

    public string $singular = 'SEO entry';

    public string $group = 'SEO';

    public string $icon = 'search';

    public array $columns = ['path' => 'Path', 'title' => 'SEO title', 'robots' => 'Robots'];

    public array $search = ['path', 'title'];

    public function query(): Builder
    {
        return parent::query()->whereNotNull('path');
    }

    public function authorizeRecord(Model $record): void
    {
        abort_if($record->path === null, 404);
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::text('path')->required()->help('e.g. / or /temples or /ardh-kumbh-2027'),
            ...SeoFields::all(),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['path'] = '/'.trim($data['path'], '/');
    }
}
