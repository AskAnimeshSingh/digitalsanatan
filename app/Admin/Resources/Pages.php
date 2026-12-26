<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;

class Pages extends Resource
{
    public const BLOCKS = ['text' => 'Text', 'image_text' => 'Image with text', 'gallery' => 'Gallery', 'video' => 'Video', 'cta' => 'Call to action', 'faqs' => 'FAQs (topic)', 'testimonials' => 'Testimonials', 'services' => 'Featured pujas', 'temples' => 'Featured temples', 'campaigns' => 'Donation campaigns'];

    public string $model = Models\Page::class;

    public string $title = 'Pages';

    public string $singular = 'Page';

    public string $group = 'Website';

    public string $icon = 'file-text';

    public array $columns = ['title' => 'Title', 'slug' => 'URL', 'status' => 'Status', 'publish_at' => 'Publish at', 'updated_at' => 'Updated'];

    public array $search = ['title', 'slug'];

    public bool $seo = true;

    public function fields(?Model $record = null): array
    {
        return [
            F::text('title')->required(), F::slug('slug'),
            F::select('status')->options(['draft' => 'Draft', 'published' => 'Published'])->required()->default('draft'),
            F::datetime('publish_at', 'Schedule for'), F::textarea('excerpt')->rules('max:500'), F::image('image', 'Header image'),
            F::richtext('body'),
            F::repeater('blocks', 'Content blocks (shown below the body)')->sub([
                F::select('type')->options(self::BLOCKS)->required(), F::text('heading'), F::textarea('text'),
                F::image('image'), F::url('url', 'Video / button URL'), F::text('label', 'Button label / FAQ topic'),
            ]),
        ];
    }
}
