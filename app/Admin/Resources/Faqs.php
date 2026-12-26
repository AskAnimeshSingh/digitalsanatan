<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Faqs extends Resource
{
    public const TOPICS = ['general' => 'General', 'puja' => 'Puja', 'chadhava' => 'Chadhava', 'donation' => 'Donation', 'kumbh' => 'Ardh Kumbh', 'payment' => 'Payment'];

    public string $model = Models\Faq::class;

    public string $title = 'FAQs';

    public string $singular = 'FAQ';

    public string $group = 'Website';

    public string $icon = 'circle-help';

    public array $columns = ['question' => 'Question', 'topic' => 'Topic', 'sort_order' => 'Order', 'is_active' => 'Active'];

    public array $search = ['question'];

    public array $order = ['sort_order', 'asc'];

    public function filters(): array
    {
        return ['topic' => self::TOPICS];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::select('topic')->options(self::TOPICS)->required()->default('general'), F::text('question')->required()->full(),
            F::textarea('answer')->required(), F::number('sort_order')->default(0), F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['sort_order'] ??= 0;
    }
}
