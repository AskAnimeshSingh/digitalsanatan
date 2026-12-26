<?php

namespace App\Admin;

use App\Admin\Resources as R;

class Registry
{
    /** key => class. Order here is the sidebar order. */
    public const RESOURCES = [
        'temples' => R\Temples::class,
        'deities' => R\Deities::class,
        'temple-categories' => R\TempleCategories::class,
        'pujas' => R\Pujas::class,
        'chadhava' => R\Chadhava::class,
        'kumbh-seva' => R\KumbhSeva::class,
        'service-categories' => R\ServiceCategories::class,
        'priests' => R\Priests::class,
        'campaigns' => R\Campaigns::class,
        'donations' => R\Donations::class,
        'events' => R\Events::class,
        'event-registrations' => R\EventRegistrations::class,
        'kumbh-dates' => R\KumbhDates::class,
        'kumbh-updates' => R\KumbhUpdates::class,
        'kumbh-registrations' => R\KumbhRegistrations::class,
        'announcements' => R\Announcements::class,
        'notification-templates' => R\NotificationTemplates::class,
        'delivery-logs' => R\DeliveryLogs::class,
        'home-sections' => R\HomeSections::class,
        'banners' => R\Banners::class,
        'pages' => R\Pages::class,
        'menus' => R\Menus::class,
        'darshans' => R\Darshans::class,
        'articles' => R\Articles::class,
        'yatra' => R\YatraPackages::class,
        'gallery' => R\Gallery::class,
        'testimonials' => R\Testimonials::class,
        'community-posts' => R\CommunityPosts::class,
        'translations' => R\Translations::class,
        'faqs' => R\Faqs::class,
        'enquiries' => R\Enquiries::class,
        'newsletter' => R\Newsletter::class,
        'seo' => R\SeoPages::class,
        'redirects' => R\Redirects::class,
        'activity' => R\ActivityLogs::class,
    ];

    public static function make(string $key): Resource
    {
        $class = self::RESOURCES[$key] ?? abort(404);
        $resource = new $class;
        $resource->key = $key;

        return $resource;
    }

    /** @return resource[] */
    public static function all(): array
    {
        return array_map(fn ($key) => self::make($key), array_keys(self::RESOURCES));
    }
}
