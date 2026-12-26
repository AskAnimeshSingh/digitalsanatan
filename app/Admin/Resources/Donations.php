<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Donations extends Resource
{
    public string $model = Models\Donation::class;

    public string $title = 'Donations';

    public string $singular = 'Donation';

    public string $group = 'Donations';

    public string $icon = 'hand-coins';

    public array $columns = ['reference' => 'Reference', 'name' => 'Donor', 'mobile' => 'Mobile', 'campaign.title' => 'Campaign', 'amount' => 'Amount', 'status' => 'Status', 'created_at' => 'Date'];

    public array $search = ['reference', 'name', 'mobile', 'email'];

    public array $with = ['campaign', 'payments'];

    public bool $canCreate = false;

    public bool $canEdit = false;

    public bool $canDelete = false;

    public bool $exportable = true;

    public function filters(): array
    {
        return ['status' => ['pending' => 'Pending', 'paid' => 'Paid', 'refunded' => 'Refunded'], 'donation_campaign_id' => Models\DonationCampaign::withTrashed()->pluck('title', 'id')->all()];
    }

    public function fields(?Model $record = null): array
    {
        return [];
    }

    public function details(Model $record): array
    {
        return [
            'Reference' => $record->reference, 'Donor' => $record->name, 'Mobile' => $record->mobile, 'Email' => $record->email,
            'Campaign' => $record->campaign?->title ?? 'General Donation', 'Amount' => money($record->amount), 'Status' => ucfirst($record->status),
            'Anonymous publicly' => $record->is_anonymous ? 'Yes' : 'No',
            'PAN' => $record->pan ? (auth()->user()->can('payments.manage') ? $record->pan : 'Hidden') : null,
            'Address' => $record->address, 'Message' => $record->message, 'Created' => $record->created_at->format('d M Y H:i'),
        ];
    }

    public function links(Model $record): array
    {
        $links = [];
        foreach ($record->payments as $payment) {
            $links['Transaction '.money($payment->amount).' ('.$payment->status.')'] = route('admin.payments.show', $payment);
        }

        return $links;
    }
}
