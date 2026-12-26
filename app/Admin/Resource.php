<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Describe a module once; list, search, filter, form, validation, export and permissions follow. */
abstract class Resource
{
    public string $key;

    public string $model;

    public string $title;

    public string $singular;

    public string $group = 'Content';

    public string $icon = 'file-text';

    public array $columns = [];

    public array $search = [];

    public array $with = [];

    public array $order = ['id', 'desc'];

    public bool $canCreate = true;

    public bool $canEdit = true;

    public bool $canDelete = true;

    public bool $seo = false;

    public bool $exportable = false;

    /** @return Field[] */
    abstract public function fields(?Model $record = null): array;

    public function query(): Builder
    {
        return $this->model::query()->with($this->with);
    }

    /** column => [value => label] */
    public function filters(): array
    {
        return [];
    }

    /** Last chance to adjust validated data before save. */
    public function saving(array &$data, Model $record, Request $request): void {}

    public function saved(Model $record, Request $request): void {}

    /** Read only facts shown above the edit form. */
    public function details(Model $record): array
    {
        return [];
    }

    /** Extra buttons on a record page: label => url */
    public function links(Model $record): array
    {
        return [];
    }

    public function authorizeRecord(Model $record): void {}

    public function deleting(Model $record): void {}
}
