<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class NotificationTemplates extends Resource
{
    public string $model = Models\NotificationTemplate::class;

    public string $title = 'Message Templates';

    public string $singular = 'Template';

    public string $group = 'Notifications';

    public string $icon = 'mail';

    public array $columns = ['name' => 'Name', 'email_enabled' => 'Email', 'sms_enabled' => 'SMS', 'whatsapp_enabled' => 'WhatsApp'];

    public array $search = ['name', 'key'];

    public array $order = ['name', 'asc'];

    public bool $canCreate = false;

    public bool $canDelete = false;

    public function fields(?Model $record = null): array
    {
        return [
            F::text('name')->required(), F::text('subject')->help('Placeholders: {name} {reference} {amount} {service} {date} {status} {link} {site}'),
            F::textarea('email_body'), F::textarea('sms_body', 'SMS / WhatsApp / in-app text')->rules('max:500'),
            F::text('sms_template_id', 'SMS DLT / flow template ID'), F::text('whatsapp_template', 'Approved WhatsApp template name'),
            F::checkbox('email_enabled', 'Send email'), F::checkbox('sms_enabled', 'Send SMS'), F::checkbox('whatsapp_enabled', 'Send WhatsApp'),
        ];
    }
}
