<?php

namespace App\Admin\Resources;

use App\Admin\Field as F;
use App\Admin\Resource;
use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class HomeSections extends Resource
{
    public const TYPES = ['hero' => 'Hero banners', 'notices' => 'Devotional announcements', 'temples' => 'Featured temples', 'pujas' => 'Popular pujas', 'chadhava' => 'Popular Chadhava', 'kumbh' => 'Ardh Kumbh 2027', 'campaigns' => 'Donation campaigns', 'darshan' => 'Daily Darshan', 'events' => 'Upcoming events', 'reels' => 'Videos', 'content' => 'Custom block (Ganga Aarti, Annadan, Gau Seva, projects...)', 'articles' => 'Devotional articles', 'testimonials' => 'Testimonials', 'faqs' => 'FAQs', 'app' => 'App download', 'newsletter' => 'Newsletter'];

    public string $model = Models\HomeSection::class;

    public string $title = 'Homepage Sections';

    public string $singular = 'Section';

    public string $group = 'Website';

    public string $icon = 'layout-dashboard';

    public array $columns = ['sort_order' => 'Order', 'type' => 'Type', 'heading' => 'Heading', 'visibility' => 'Visibility', 'is_active' => 'Active'];

    public array $search = ['heading'];

    public array $order = ['sort_order', 'asc'];

    public function fields(?Model $record = null): array
    {
        return [
            F::select('type')->options(self::TYPES)->required(), F::number('sort_order', 'Order')->default(100),
            F::text('heading'), F::text('subheading'),
            F::richtext('body', 'Text (custom blocks)'), F::image('image'),
            F::text('button_label'), F::url('button_url'),
            F::number('item_limit', 'Items to show')->default(8)->rules('integer|min:1|max:24'),
            F::select('visibility')->options(['all' => 'Everyone', 'guest' => 'Guests only', 'auth' => 'Logged in only'])->required()->default('all'),
            F::checkbox('is_active', 'Active')->default(true),
        ];
    }

    public function saving(array &$data, Model $record, Request $request): void
    {
        $data['sort_order'] ??= 100;
        $data['item_limit'] ??= 8;
    }
}
