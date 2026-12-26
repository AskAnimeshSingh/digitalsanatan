<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Newsletter extends Resource
{
    public string $model = Models\NewsletterSubscriber::class;

    public string $title = 'Newsletter';

    public string $singular = 'Subscriber';

    public string $group = 'People';

    public string $icon = 'at-sign';

    public array $columns = ['email' => 'Email', 'is_active' => 'Active', 'created_at' => 'Subscribed'];

    public array $search = ['email'];

    public bool $exportable = true;

    public function fields(?Model $record = null): array
    {
        return [F::email('email')->required(), F::checkbox('is_active', 'Active')->default(true)];
    }
}
