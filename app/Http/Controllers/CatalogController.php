<?php

namespace App\Http\Controllers;

use App\Models as M;
use App\Services\BookingService;
use Illuminate\Http\Request;

/** Temples, seva, donations, darshan, events, library and yatra: read only public pages. */
class CatalogController extends Controller
{
    private function like(Request $request): ?string
    {
        $term = trim(mb_substr((string) $request->query('q'), 0, 60));

        return $term === '' ? null : '%'.addcslashes($term, '%_\\').'%';
    }

    public function temples(Request $request)
    {
        $temples = M\Temple::active()->with('deity', 'category')
            ->when($this->like($request), fn ($q, $like) => $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('city', 'like', $like)))
            ->when($request->query('state'), fn ($q, $v) => $q->where('state', $v))
            ->when($request->query('city'), fn ($q, $v) => $q->where('city', $v))
            ->when($request->query('deity'), fn ($q, $v) => $q->whereHas('deity', fn ($d) => $d->where('slug', $v)))
            ->when($request->query('category'), fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->orderByDesc('is_featured')->orderBy('name')->paginate(12)->withQueryString();

        return view('site.temples.index', [
            'temples' => $temples,
            'states' => M\Temple::active()->distinct()->orderBy('state')->pluck('state'),
            'cities' => M\Temple::active()->when($request->query('state'), fn ($q, $v) => $q->where('state', $v))->distinct()->orderBy('city')->pluck('city'),
            'deities' => M\Deity::orderBy('name')->pluck('name', 'slug'),
            'categories' => M\TempleCategory::orderBy('name')->pluck('name', 'slug'),
        ]);
    }

    public function temple(string $slug)
    {
        $temple = M\Temple::active()->with('deity', 'category', 'seo')->where('slug', $slug)->firstOrFail();

        return view('site.temples.show', [
            'temple' => $temple,
            'services' => $temple->services()->active()->with('temple')->withMin('activePackages as min_price', 'price')->get()->groupBy('type'),
            'events' => $temple->events()->upcoming()->limit(6)->get(),
        ]);
    }

    public function services(Request $request)
    {
        $type = $request->route('type');
        $services = M\Service::active()->ofType($type)->with('temple')->withMin('activePackages as min_price', 'price')
            ->when($this->like($request), fn ($q, $like) => $q->where('title', 'like', $like))
            ->when($request->query('category'), fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->when($request->query('temple'), fn ($q, $v) => $q->whereHas('temple', fn ($c) => $c->where('slug', $v)))
            ->orderByDesc('is_featured')->latest()->paginate(12)->withQueryString();

        return view('site.services.index', [
            'type' => $type, 'services' => $services,
            'categories' => M\ServiceCategory::where('type', $type)->orderBy('sort_order')->pluck('name', 'slug'),
            'temples' => M\Temple::active()->whereHas('services', fn ($q) => $q->active()->ofType($type))->orderBy('name')->pluck('name', 'slug'),
        ]);
    }

    public function service(Request $request, string $slug, BookingService $bookings)
    {
        $service = M\Service::active()->ofType($request->route('type'))->with('temple', 'category', 'activePackages', 'activeAddons', 'slots', 'seo')->where('slug', $slug)->firstOrFail();

        return view($service->type === 'chadhava' ? 'site.services.chadhava' : 'site.services.show', ['service' => $service, 'minDate' => $bookings->earliestDate($service)->toDateString()]);
    }

    public function campaigns()
    {
        return view('site.donate.index', ['campaigns' => M\DonationCampaign::open()->withRaised()->orderByDesc('is_featured')->latest()->paginate(12)]);
    }

    public function campaign(?string $slug = null)
    {
        $campaign = $slug ? M\DonationCampaign::open()->withRaised()->with('seo')->where('slug', $slug)->firstOrFail() : null;

        return view('site.donate.show', ['campaign' => $campaign]);
    }

    public function darshan()
    {
        $items = M\Darshan::published()->with('deity', 'temple')->orderByDesc('date')->orderByDesc('id')->paginate(13);

        return view('site.darshan.index', ['items' => $items]);
    }

    public function darshanShow(int $id)
    {
        return view('site.darshan.show', ['darshan' => M\Darshan::published()->with('deity', 'temple')->findOrFail($id)]);
    }

    public function events(Request $request)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : null;
        $events = M\Event::where('is_active', true)
            ->when($month, fn ($q) => $q->whereBetween('starts_at', [$month.'-01 00:00:00', date('Y-m-t', strtotime($month.'-01')).' 23:59:59']), fn ($q) => $q->where('starts_at', '>=', today()))
            ->when(in_array($request->query('type'), ['event', 'festival'], true), fn ($q) => $q->where('type', $request->query('type')))
            ->orderBy('starts_at')->paginate(12)->withQueryString();

        return view('site.events.index', ['events' => $events, 'month' => $month]);
    }

    public function event(string $slug)
    {
        $event = M\Event::where('is_active', true)->with('temple', 'seo')->where('slug', $slug)->firstOrFail();

        return view('site.events.show', ['event' => $event]);
    }

    public function library(Request $request)
    {
        $category = $request->query('category');
        $articles = M\Article::where('is_active', true)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($this->like($request), fn ($q, $like) => $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('title_hi', 'like', $like)))
            ->orderByDesc('is_featured')->latest()->paginate(12)->withQueryString();

        return view('site.library.index', ['articles' => $articles, 'category' => $category]);
    }

    public function article(string $slug)
    {
        $article = M\Article::where('is_active', true)->with('seo')->where('slug', $slug)->firstOrFail();

        return view('site.library.show', ['article' => $article, 'related' => M\Article::where('is_active', true)->where('category', $article->category)->whereKeyNot($article->id)->latest()->limit(3)->get()]);
    }

    public function yatra()
    {
        return view('site.yatra.index', ['packages' => M\YatraPackage::where('is_active', true)->latest()->paginate(12)]);
    }

    public function yatraShow(string $slug)
    {
        return view('site.yatra.show', ['package' => M\YatraPackage::where('is_active', true)->with('seo')->where('slug', $slug)->firstOrFail()]);
    }

    public function kumbh()
    {
        return view('site.kumbh.index', [
            'dates' => M\KumbhDate::where('is_verified', true)->orderBy('date')->get(),
            'updates' => M\KumbhUpdate::live()->limit(6)->get(),
            'services' => M\Service::active()->ofType('kumbh')->withMin('activePackages as min_price', 'price')->orderByDesc('is_featured')->limit(9)->get(),
            'temples' => M\Temple::active()->where('in_kumbh', true)->limit(8)->get(),
            'events' => M\Event::upcoming()->where('in_kumbh', true)->limit(6)->get(),
            'campaigns' => M\DonationCampaign::open()->withRaised()->where('category', 'kumbh')->limit(3)->get(),
            'faqs' => M\Faq::where('is_active', true)->where('topic', 'kumbh')->orderBy('sort_order')->get(),
            'protocolFee' => EnquiryController::protocolFee(),
        ]);
    }

    public function kumbhUpdates(Request $request)
    {
        $type = $request->query('type');

        return view('site.kumbh.updates', ['type' => $type, 'updates' => M\KumbhUpdate::live()->when($type, fn ($q) => $q->where('type', $type))->paginate(15)->withQueryString()]);
    }
}
