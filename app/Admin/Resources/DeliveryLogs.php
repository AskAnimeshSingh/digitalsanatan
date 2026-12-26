<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class DeliveryLogs extends Resource
{
    public string $model = Models\DeliveryLog::class;

    public string $title = 'Delivery Logs';

    public string $singular = 'Log';

    public string $group = 'Notifications';

    public string $icon = 'list-checks';

    public array $columns = ['created_at' => 'When', 'channel' => 'Channel', 'recipient' => 'Recipient', 'template' => 'Template', 'status' => 'Status', 'error' => 'Error'];

    public array $search = ['recipient', 'template'];

    public bool $canCreate = false;

    public bool $canEdit = false;

    public bool $canDelete = false;

    public function filters(): array
    {
        return ['status' => ['sent' => 'Sent', 'failed' => 'Failed'], 'channel' => ['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp']];
    }

    public function fields(?Model $record = null): array
    {
        return [];
    }
}
