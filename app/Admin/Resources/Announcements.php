<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Announcements extends Resource
{
    public string $model = Models\Announcement::class;

    public string $title = 'Announcements (Bell)';

    public string $singular = 'Announcement';

    public string $group = 'Notifications';

    public string $icon = 'bell-ring';

    public array $columns = ['title' => 'Title', 'type' => 'Type', 'audience' => 'Audience', 'is_pinned' => 'Pinned', 'is_published' => 'Published', 'publish_at' => 'Publish at', 'expires_at' => 'Expires'];

    public array $search = ['title'];

    public function fields(?Model $record = null): array
    {
        return [
            F::select('type')->options(Models\Announcement::TYPES)->required(), F::text('title')->required(),
            F::textarea('body', 'Description'), F::image('image'),
            F::text('button_label', 'Button label'), F::url('url', 'Destination URL'),
            F::select('audience')->options(['all' => 'Everyone', 'users' => 'Logged in users', 'donors' => 'Donors', 'devotees' => 'Devotees with bookings'])->required()->default('all'),
            F::select('priority')->options([1 => 'Normal', 2 => 'High', 3 => 'Urgent'])->required()->default(1),
            F::datetime('publish_at'), F::datetime('expires_at'),
            F::checkbox('is_pinned', 'Pin to top'), F::checkbox('show_in_topbar', 'Also show in the top announcement bar'), F::checkbox('is_published', 'Published')->default(true),
        ];
    }
}
