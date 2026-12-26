<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class KumbhDates extends Resource
{
    public string $model = Models\KumbhDate::class;

    public string $title = 'Bathing Dates';

    public string $singular = 'Date';

    public string $group = 'Ardh Kumbh 2028';

    public string $icon = 'calendar-check';

    public array $columns = ['date' => 'Date', 'title' => 'Title', 'kind' => 'Kind', 'is_verified' => 'Verified'];

    public array $search = ['title'];

    public array $order = ['date', 'asc'];

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title')->required(), F::date('date')->required(),
            F::select('kind')->options(['snan' => 'Bathing (Snan)', 'festival' => 'Festival', 'ceremony' => 'Ceremony'])->required(),
            F::url('source_url', 'Official source URL')->help('Required to mark as verified'),
            F::textarea('description'),
            F::checkbox('is_verified', 'Verified against official notification')->help('Only verified dates are shown publicly'),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        if ($data['is_verified'] && blank($data['source_url'] ?? null)) {
            throw ValidationException::withMessages(['source_url' => 'Add the official source before marking a date verified.']);
        }
    }
}
