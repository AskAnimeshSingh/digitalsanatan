<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class ActivityLogs extends Resource
{
    public string $model = Models\ActivityLog::class;

    public string $title = 'Activity Log';

    public string $singular = 'Entry';

    public string $group = 'System';

    public string $icon = 'history';

    public array $columns = ['created_at' => 'When', 'user.name' => 'User', 'action' => 'Action', 'description' => 'Description', 'ip' => 'IP'];

    public array $search = ['description', 'action', 'ip'];

    public array $with = ['user'];

    public bool $canCreate = false;

    public bool $canEdit = false;

    public bool $canDelete = false;

    public function fields(?Model $record = null): array
    {
        return [];
    }
}
