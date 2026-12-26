<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Enquiries extends Resource
{
    public string $model = Models\Enquiry::class;

    public string $title = 'Enquiries & Applications';

    public string $singular = 'Enquiry';

    public string $group = 'People';

    public string $icon = 'inbox';

    public array $columns = ['reference' => 'Reference', 'type' => 'Type', 'name' => 'Name', 'mobile' => 'Mobile', 'subject' => 'Subject', 'status' => 'Status', 'created_at' => 'Received'];

    public array $search = ['reference', 'name', 'mobile', 'email'];

    public bool $canCreate = false;

    public bool $exportable = true;

    public function filters(): array
    {
        return ['type' => Models\Enquiry::TYPES, 'status' => KumbhRegistrations::STATUSES];
    }

    public function fields(?Model $record = null): array
    {
        return (new KumbhRegistrations)->fields($record);
    }

    public function details(Model $record): array
    {
        return array_merge([
            'Reference' => $record->reference, 'Type' => Models\Enquiry::TYPES[$record->type] ?? $record->type, 'Name' => $record->name,
            'Mobile' => $record->mobile, 'Email' => $record->email, 'Subject' => $record->subject, 'Message' => $record->message,
        ], collect($record->meta)->mapWithKeys(fn ($v, $k) => [ucwords(str_replace('_', ' ', $k)) => $v])->all());
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        unset($data['reply']);
    }

    public function saved(Model $record, Request $request): void
    {
        (new KumbhRegistrations)->saved($record, $request);
    }
}
