<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class EventRegistrations extends Resource
{
    public string $model = Models\EventRegistration::class;

    public string $title = 'Event Registrations';

    public string $singular = 'Registration';

    public string $group = 'Events';

    public string $icon = 'ticket';

    public array $columns = ['reference' => 'Reference', 'event.title' => 'Event', 'name' => 'Name', 'mobile' => 'Mobile', 'persons' => 'Persons', 'amount' => 'Amount', 'status' => 'Status'];

    public array $search = ['reference', 'name', 'mobile'];

    public array $with = ['event'];

    public bool $canCreate = false;

    public bool $canDelete = false;

    public bool $exportable = true;

    public function fields(?Model $record = null): array
    {
        return [F::select('status')->options(['pending' => 'Pending payment', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'])->required()];
    }

    public function details(Model $record): array
    {
        return ['Reference' => $record->reference, 'Event' => $record->event->title, 'Name' => $record->name, 'Mobile' => $record->mobile, 'Email' => $record->email, 'Persons' => $record->persons, 'Amount' => money($record->amount)];
    }
}
