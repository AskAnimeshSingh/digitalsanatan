<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use App\Services\I18n\Dictionary;
use App\Support\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Translations extends Resource
{
    public string $model = Models\Translation::class;

    public string $title = 'Translations';

    public string $singular = 'Translation';

    public string $group = 'Website';

    public string $icon = 'languages';

    public array $columns = ['source' => 'Original text', 'value' => 'Translation', 'locale' => 'Language', 'is_done' => 'Done'];

    public array $search = ['source', 'value'];

    public bool $canCreate = false;

    public function filters(): array
    {
        return ['is_done' => [0 => 'Missing', 1 => 'Translated'], 'locale' => ['hi' => 'Into Hindi', 'en' => 'Into English']];
    }

    public function fields(?Model $record = null): array
    {
        return [F::textarea('value', 'Translation')->required()->help('Your wording replaces the automatic one')];
    }

    public function details(Model $record): array
    {
        // Shown as typed, never translated, so the translator sees the real original.
        return ['Original text' => $record->source];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['is_done'] = true;
        $data['is_manual'] = true;
    }

    public function saved(Model $record, Request $request): void
    {
        app(Dictionary::class)->forget();
        PageCache::flush();
    }
}
