<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Campaigns extends Resource
{
    public const CATEGORIES = ['general' => 'General Donation', 'temple' => 'Temple Development', 'annadan' => 'Annadan Seva', 'gau' => 'Gau Seva', 'events' => 'Religious Events', 'needy' => 'Poor and Needy Assistance', 'education' => 'Education Support', 'medical' => 'Medical Assistance', 'kumbh' => 'Ardh Kumbh 2027', 'special' => 'Special Religious Projects'];

    public string $model = Models\DonationCampaign::class;

    public string $title = 'Donation Campaigns';

    public string $singular = 'Campaign';

    public string $group = 'Donations';

    public string $icon = 'heart-handshake';

    public array $columns = ['image' => 'Image', 'title' => 'Title', 'category' => 'Category', 'target_amount' => 'Target', 'raised' => 'Raised', 'is_active' => 'Active'];

    public array $search = ['title'];

    public bool $seo = true;

    public function query(): Builder
    {
        return parent::query()->withRaised();
    }

    public function filters(): array
    {
        return ['category' => self::CATEGORIES];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title')->required(), F::slug('slug'),
            F::select('category')->options(self::CATEGORIES)->required(),
            F::money('target_amount', 'Target (₹)'), F::money('min_amount', 'Minimum donation (₹)')->default(1),
            F::lines('suggested_amounts', 'Suggested amounts')->help('One amount per line'),
            F::date('starts_on'), F::date('ends_on'),
            F::textarea('excerpt', 'Short description')->rules('max:500'), F::richtext('description'),
            F::image('image'), F::checkbox('is_featured', 'Featured'), F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['min_amount'] ??= 1;
        $data['suggested_amounts'] = array_values(array_filter(array_map('floatval', $data['suggested_amounts'] ?? []))) ?: null;
    }
}
