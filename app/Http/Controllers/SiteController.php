<?php

namespace App\Http\Controllers;

use App\Models as M;
use App\Support\PageCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SiteController extends Controller
{
    public function home()
    {
        $sections = M\HomeSection::where('is_active', true)
            ->whereIn('visibility', ['all', auth()->check() ? 'auth' : 'guest'])->orderBy('sort_order')->get();

        $sections->each(function ($s) {
            $limit = $s->item_limit;
            $s->items = match ($s->type) {
                'hero' => M\Banner::live()->limit(6)->get(),
                'notices' => M\Announcement::live()->for(null)->limit(min($limit, 4))->get(),
                'temples' => M\Temple::active()->where('is_featured', true)->with('deity')->limit($limit)->get(),
                'pujas', 'chadhava' => M\Service::active()->ofType($s->type === 'pujas' ? 'puja' : 'chadhava')->with('temple')->withMin('activePackages as min_price', 'price')->orderByDesc('is_featured')->latest()->limit($limit)->get(),
                'kumbh' => M\KumbhDate::where('is_verified', true)->where('date', '>=', today())->orderBy('date')->limit(4)->get(),
                'campaigns' => M\DonationCampaign::open()->withRaised()->orderByDesc('is_featured')->limit($limit)->get(),
                'darshan' => M\Darshan::published()->with('deity', 'temple')->orderByDesc('date')->limit(min($limit, 4))->get(),
                'events' => M\Event::upcoming()->limit($limit)->get(),
                'articles' => M\Article::where('is_active', true)->orderByDesc('is_featured')->latest()->limit($limit)->get(),
                'testimonials' => M\Testimonial::where('is_active', true)->orderBy('sort_order')->limit($limit)->get(),
                'reels' => M\CommunityPost::approved()->where('type', 'video')->limit(min($limit, 8))->get()
                    ->concat(M\GalleryItem::where('is_active', true)->where('type', 'video')->orderBy('sort_order')->latest()->limit(4)->get()),
                // Puja and Chadhava questions are left off the home page while those services are hidden.
                'faqs' => M\Faq::where('is_active', true)->whereNotIn('topic', ['puja', 'chadhava'])->orderBy('sort_order')->limit($limit)->get(),
                default => collect(),
            };
        });

        return view('site.home', ['sections' => $sections]);
    }

    public function page(string $slug)
    {
        $page = M\Page::published()->with('seo')->where('slug', $slug)->firstOrFail();

        return view('site.page', ['page' => $page]);
    }

    public function search(Request $request)
    {
        $term = trim(mb_substr((string) $request->query('q'), 0, 60));
        $results = [];
        if (mb_strlen($term) >= 2) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $results = [
                'Temples' => M\Temple::active()->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('city', 'like', $like))->limit(12)->get()->map(fn ($t) => [$t->name, $t->city, route('temples.show', $t->slug)]),
                'Puja, Chadhava & Seva' => M\Service::active()->where('title', 'like', $like)->limit(12)->get()->map(fn ($s) => [$s->title, ucfirst($s->type), $s->url()]),
                'Donation campaigns' => M\DonationCampaign::open()->where('title', 'like', $like)->limit(8)->get()->map(fn ($c) => [$c->title, 'Donation', route('donate.show', $c->slug)]),
                'Events' => M\Event::upcoming()->where('title', 'like', $like)->limit(8)->get()->map(fn ($e) => [$e->title, $e->starts_at->format('d M Y'), route('events.show', $e->slug)]),
                'Sacred Library' => M\Article::where('is_active', true)->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('title_hi', 'like', $like))->limit(12)->get()->map(fn ($a) => [$a->title, M\Article::CATEGORIES[$a->category] ?? '', route('library.show', $a->slug)]),
            ];
        }

        return view('site.search', ['term' => $term, 'results' => array_filter($results, fn ($r) => count($r))]);
    }

    public function gallery()
    {
        return view('site.gallery', ['items' => M\GalleryItem::where('is_active', true)->where('type', 'photo')->orderBy('sort_order')->latest()->paginate(24), 'title' => 'Gallery',
            'shared' => M\CommunityPost::approved()->where('type', 'image')->limit(24)->get()]);
    }

    public function testimonials()
    {
        return view('site.testimonials', ['items' => M\Testimonial::where('is_active', true)->orderBy('sort_order')->paginate(24)]);
    }

    public function faqs()
    {
        return view('site.faqs', ['groups' => M\Faq::where('is_active', true)->orderBy('sort_order')->get()->groupBy('topic')]);
    }

    public function sitemap()
    {
        $xml = Cache::remember('sitemap.'.PageCache::version(), 3600, function () {
            $urls = collect(['/', '/temples', '/pujas', '/chadhava', '/donate', '/ardh-kumbh-2027', '/darshan', '/events', '/library', '/yatra', '/gallery', '/videos', '/blogs', '/faqs', '/contact'])
                ->map(fn ($p) => [url($p), null]);

            $add = function ($query, callable $link) use (&$urls) {
                foreach ($query->when(method_exists($query->getModel(), 'seo'), fn ($q) => $q->with('seo'))->lazy(500) as $row) {
                    if (! str_starts_with((string) (method_exists($row, 'seo') ? $row->seo?->robots : ''), 'noindex')) {
                        $urls->push([$link($row), $row->updated_at]);
                    }
                }
            };
            $add(M\Temple::active(), fn ($r) => route('temples.show', $r->slug));
            $add(M\Service::active(), fn ($r) => $r->url());
            $add(M\DonationCampaign::open(), fn ($r) => route('donate.show', $r->slug));
            $add(M\Event::where('is_active', true), fn ($r) => route('events.show', $r->slug));
            $add(M\Article::where('is_active', true), fn ($r) => route('library.show', $r->slug));
            $add(M\YatraPackage::where('is_active', true), fn ($r) => route('yatra.show', $r->slug));
            $add(M\CommunityPost::where('status', 'approved')->where('type', 'blog'), fn ($r) => route('blogs.show', $r->id));
            $add(M\Page::published(), fn ($r) => route('page', $r->slug));

            return view('site.sitemap', ['urls' => $urls])->render();
        });

        return response($xml)->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $lines = setting('seo.noindex_site') === '1'
            ? ['User-agent: *', 'Disallow: /']
            : ['User-agent: *', 'Disallow: '.parse_url(url('admin'), PHP_URL_PATH), 'Disallow: '.parse_url(url('account'), PHP_URL_PATH), trim((string) setting('seo.robots_extra')), 'Sitemap: '.url('sitemap.xml')];

        return response(implode("\n", array_filter($lines))."\n")->header('Content-Type', 'text/plain');
    }
}
