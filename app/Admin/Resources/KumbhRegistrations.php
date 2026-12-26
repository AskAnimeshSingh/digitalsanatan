<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use App\Services\Notifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class KumbhRegistrations extends Resource
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'in_progress' => 'In Progress', 'confirmed' => 'Confirmed', 'closed' => 'Closed'];

    public string $model = Models\KumbhRegistration::class;

    public string $title = 'Kumbh Registrations';

    public string $singular = 'Registration';

    public string $group = 'Ardh Kumbh 2027';

    public string $icon = 'users';

    public array $columns = ['reference' => 'Reg. ID', 'name' => 'Name', 'mobile' => 'Mobile', 'state' => 'State', 'visitors' => 'Visitors', 'visit_date' => 'Visit date', 'needs_protocol' => 'Protocol', 'payment_state' => 'Charge', 'status' => 'Status', 'assignee.name' => 'Assigned'];

    public array $search = ['reference', 'name', 'mobile', 'city', 'state'];

    public array $with = ['assignee', 'payments'];

    public bool $canCreate = false;

    public bool $exportable = true;

    public function filters(): array
    {
        return ['status' => self::STATUSES, 'needs_protocol' => [1 => 'Protocol requested', 0 => 'No protocol']];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::select('status')->options(self::STATUSES)->required(),
            F::select('assigned_to', 'Support representative')->options(fn () => Models\User::where('is_staff', true)->orderBy('name')->pluck('name', 'id')->all()),
            F::text('coordinator_name')->help('Shown to the devotee on the tracking page'),
            F::text('coordinator_phone')->help('Shown to the devotee on the tracking page'),
            F::textarea('internal_notes'),
            F::textarea('reply', 'Send a message to the devotee (email / SMS)'),
        ];
    }

    public function details(Model $record): array
    {
        return [
            'Registration ID' => $record->reference, 'Name' => $record->name, 'Mobile' => $record->mobile, 'Email' => $record->email,
            'From' => implode(', ', array_filter([$record->city, $record->state, $record->country])), 'Visitors' => $record->visitors,
            'Preferred date' => $record->visit_date?->format('d M Y'), 'Accommodation' => $record->needs_accommodation ? 'Required' : 'No',
            'Travel help' => $record->needs_travel ? 'Required' : 'No', 'Protocol assistance' => $record->needs_protocol ? 'Requested' : 'No',
            'Protocol charge' => $record->payment_state,
            'Arriving by' => Models\KumbhRegistration::ARRIVAL_MODES[$record->arrival_mode] ?? null, 'Arrival point' => $record->arrival_point,
            'Senior citizens' => $record->senior_citizens ?: null, 'Wheelchair' => $record->needs_wheelchair ? 'Required' : null, 'Language' => $record->language,
            'Special assistance' => $record->special_assistance, 'Notes' => $record->notes,
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        unset($data['reply']);
    }

    public function saved(Model $record, Request $request): void
    {
        if (filled($request->input('reply'))) {
            app(Notifier::class)->send('enquiry_reply', ['name' => $record->name, 'reference' => $record->reference, 'message' => $request->input('reply')], $record->email, $record->mobile);
        }
    }
}
