<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Gallery extends Resource
{
    public string $model = Models\GalleryItem::class;

    public string $title = 'Gallery & Videos';

    public string $singular = 'Item';

    public string $group = 'Website';

    public string $icon = 'images';

    public array $columns = ['image' => 'Image', 'title' => 'Title', 'type' => 'Type', 'album' => 'Album', 'is_active' => 'Active'];

    public array $search = ['title', 'album'];

    public function fields(?Model $record = null): array
    {
        return [
            F::select('type')->options(['photo' => 'Photo', 'video' => 'Video'])->required()->default('photo'), F::text('title')->required(),
            F::text('album'), F::image('image', 'Photo / video poster'), F::url('video_url', 'YouTube URL'),
            F::number('sort_order')->default(0), F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['sort_order'] ??= 0;
    }
}
