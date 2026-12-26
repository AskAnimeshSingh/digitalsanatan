<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class CommunityPosts extends Resource
{
    public string $model = Models\CommunityPost::class;

    public string $title = 'User Uploads';

    public string $singular = 'Upload';

    public string $group = 'Website';

    public string $icon = 'clapperboard';

    public array $columns = ['title' => 'Title', 'type' => 'Type', 'user.name' => 'Uploaded by', 'status' => 'Status', 'created_at' => 'Sent'];

    public array $search = ['title', 'caption'];

    public array $with = ['user'];

    public bool $canCreate = false;

    public function filters(): array
    {
        return ['status' => Models\CommunityPost::STATUSES, 'type' => Models\CommunityPost::TYPES];
    }

    public function fields(?Model $record = null): array
    {
        return [
            F::select('status')->options(Models\CommunityPost::STATUSES)->required()->help('Approve to publish on the website. Open the file first.'),
            F::text('title')->required(),
            ...($record?->type === 'blog' ? [F::textarea('body', 'Blog text')->required()] : [F::textarea('caption')]),
            F::text('reject_reason', 'Reason for rejection')->help('Shown to the devotee'),
        ];
    }

    public function details(Model $record): array
    {
        return [
            'Uploaded by' => $record->user?->name, 'Mobile' => $record->user?->mobile, 'Email' => $record->user?->email,
            'Type' => Models\CommunityPost::TYPES[$record->type] ?? $record->type, 'Sent' => $record->created_at->format('d M Y, h:i A'),
        ];
    }

    public function links(Model $record): array
    {
        return $record->path ? ['View file' => route('admin.community-posts.media', $record)] : [];
    }

    public function saved(Model $record, Request $request): void
    {
        $record->syncVisibility();
    }
}
