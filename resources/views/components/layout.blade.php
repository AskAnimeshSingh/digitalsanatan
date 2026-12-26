@props(['title' => null, 'description' => null, 'image' => null, 'model' => null, 'crumbs' => [], 'schema' => [], 'noindex' => false])
@php
    $path = '/'.trim(request()->path(), '/');
    $meta = $model?->seo ?? \Illuminate\Support\Facades\Cache::remember('seo.'.\App\Support\PageCache::version().'.'.sha1($path), 600, fn () => \App\Models\SeoMetadata::where('path', $path)->first() ?? false) ?: null;
    $pageTitle = $meta?->title ?: ($title ? $title.' | '.site_name() : setting('seo.title', site_name()));
    $pageDescription = $meta?->description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($description ?: setting('seo.description'))), 160);
    $canonical = $meta?->canonical ?: url()->current().(request()->query('page') > 1 ? '?page='.(int) request()->query('page') : '');
    $robots = setting('seo.noindex_site') === '1' || $noindex ? 'noindex,nofollow' : ($meta?->robots ?: 'index,follow');
    $ogImage = $meta?->og_image ?: ($image ?: media_url(setting('seo.og_image'), 'images/brand/og.jpg'));

    $graph = [
        ['@type' => 'Organization', '@id' => url('/').'#org', 'name' => site_name(), 'url' => url('/'), 'logo' => brand_logo(),
            'email' => setting('contact.email'), 'telephone' => setting('contact.phone'), 'address' => setting('contact.address'),
            'sameAs' => array_values(array_filter([setting('social.facebook'), setting('social.instagram'), setting('social.youtube'), setting('social.x')]))],
        ['@type' => 'WebSite', 'name' => site_name(), 'url' => url('/'), 'potentialAction' => ['@type' => 'SearchAction', 'target' => url('search').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
        ['@type' => 'WebPage', 'name' => $pageTitle, 'url' => $canonical, 'description' => $pageDescription],
    ];
    if ($crumbs) {
        $list = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')]];
        foreach (array_keys($crumbs) as $i => $label) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $label, 'item' => $crumbs[$label] ?: $canonical];
        }
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }
    $graph = array_merge($graph, $schema);
    $graph = array_map(fn ($node) => array_filter($node), $graph);
    $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
    $custom = $meta?->schema_json ? json_decode($meta->schema_json, true) : null;
    $header = $menus['header'] ?? collect();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    @if($meta?->keywords)<meta name="keywords" content="{{ $meta->keywords }}">@endif
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ site_name() }}">
    <meta property="og:title" content="{{ $meta?->og_title ?: $pageTitle }}">
    <meta property="og:description" content="{{ $meta?->og_description ?: $pageDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="{{ setting('theme.maroon', '#7a1418') }}">
    @if(setting('seo.google_verification'))<meta name="google-site-verification" content="{{ setting('seo.google_verification') }}">@endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-url" content="{{ url('/') }}">
    <link rel="icon" href="{{ brand_logo('favicon') }}">
    <link rel="apple-touch-icon" href="{{ brand_logo('favicon') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>:root{--c-primary:{{ setting('theme.primary', '#e8620c') }};--c-maroon:{{ setting('theme.maroon', '#7a1418') }};--c-gold:{{ setting('theme.gold', '#d9a128') }};--c-ivory:{{ setting('theme.ivory', '#fff9ef') }}}</style>
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], $jsonFlags) !!}</script>
    @if($custom)<script type="application/ld+json">{!! json_encode($custom, $jsonFlags) !!}</script>@endif
</head>
<body x-data="{ menu: false }" class="pb-16 lg:pb-0">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">Skip to content</a>

@if($topbar)
    <a href="{{ route('announcements.show', $topbar->id) }}" class="block bg-maroon text-center text-sm text-white px-4 py-1.5">
        <x-lucide-megaphone class="inline size-4 -mt-0.5 text-gold"/> {{ $topbar->title }}
    </a>
@endif

<header class="sticky top-0 z-40 border-b border-gold/30 bg-ivory/95 backdrop-blur">
    <div class="container-x grid h-16 grid-cols-[1fr_auto_1fr] items-center gap-1 lg:flex lg:h-20 lg:gap-4">
        <div class="flex items-center lg:hidden">
            <button class="-ml-2 p-2" @click="menu = true" aria-label="Open menu"><x-lucide-menu class="size-6"/></button>
        </div>
        <a href="{{ route('home') }}" class="flex min-w-0 shrink-0 items-center justify-center gap-1.5 sm:gap-3 lg:justify-start lg:gap-2">
            <img src="{{ brand_logo() }}" alt="{{ site_name() }} logo" width="64" height="64" class="size-10 shrink-0 sm:size-12 lg:size-14">
            <span class="min-w-0 text-center leading-tight lg:text-left">
                <span class="block whitespace-nowrap font-display text-[13px] leading-tight text-maroon min-[400px]:text-[15px] sm:text-2xl lg:text-base xl:text-xl">{{ setting('site.name_hi', site_name()) }}</span>
                <span translate="no" class="block whitespace-nowrap text-[7.5px] font-semibold uppercase text-primary min-[400px]:text-[9px] sm:text-xs lg:hidden xl:block xl:text-[10px] xl:tracking-wide">{{ site_name() }}</span>
            </span>
        </a>

        <nav class="hidden flex-1 items-center justify-center gap-3 text-[13px] font-semibold lg:flex xl:gap-6 xl:text-sm" aria-label="Main">
            @foreach($header as $item)
                <div class="relative group">
                    <a href="{{ \Illuminate\Support\Str::startsWith($item->url, '/') ? url($item->url) : $item->url }}" @class(['whitespace-nowrap hover:text-primary', 'rounded-full bg-primary px-3 py-1.5 text-white hover:text-white' => $item->highlight])>{{ $item->label }}</a>
                    @if($item->children->isNotEmpty())
                        <div class="absolute left-0 top-full hidden min-w-48 card p-2 group-hover:block group-focus-within:block">
                            @foreach($item->children as $child)<a class="block rounded px-3 py-1.5 hover:bg-cream" href="{{ \Illuminate\Support\Str::startsWith($child->url, '/') ? url($child->url) : $child->url }}">{{ $child->label }}</a>@endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </nav>

        <div class="flex shrink-0 items-center justify-end gap-1 sm:gap-2">
            <x-language-switch/>
            <a x-show="!$store.me.user" href="{{ route('login') }}" class="btn btn-primary btn-sm px-2.5 sm:px-4 sm:py-2"><x-lucide-user class="size-4"/><span class="hidden sm:inline">Login</span><span class="sr-only sm:hidden">Login</span></a>
            <a x-cloak x-show="$store.me.user" :href="$store.me.user?.staff ? '{{ url('admin') }}' : '{{ url('account') }}'" class="btn btn-outline btn-sm sm:px-4 sm:py-2">
                <x-lucide-circle-user class="size-4"/><span class="hidden max-w-24 truncate sm:inline lg:hidden xl:inline" x-text="$store.me.user?.name"></span>
            </a>
        </div>
    </div>
</header>

<div x-cloak x-show="menu" class="fixed inset-0 z-50 lg:hidden">
    <div class="absolute inset-0 bg-black/50" @click="menu = false"></div>
    <aside class="absolute inset-y-0 left-0 w-72 max-w-[85%] overflow-y-auto bg-ivory p-4">
        <div class="flex items-center justify-between mb-3"><strong class="font-display text-maroon text-lg">Menu</strong><button @click="menu = false" aria-label="Close menu" class="p-2"><x-lucide-x class="size-5"/></button></div>
        <form action="{{ route('search') }}" class="mb-3"><input class="input" type="search" name="q" placeholder="Search temples, events..."></form>
        <div x-cloak x-show="$store.me.user" class="mb-3 rounded-xl border border-gold/30 bg-white p-2 text-sm font-semibold">
            <p class="truncate px-2 py-1 text-maroon" translate="no" x-text="$store.me.user?.name"></p>
            <a x-show="$store.me.user?.staff" href="{{ url('admin') }}" class="block rounded-lg px-2 py-2 hover:bg-cream">Admin panel</a>
            @foreach(\App\Http\Controllers\AccountController::TABS as $key => $label)
                <a href="{{ route('account', $key === 'overview' ? null : $key) }}" class="block rounded-lg px-2 py-2 hover:bg-cream">{{ $label }}</a>
            @endforeach
            <a href="{{ route('reels.create') }}" class="block rounded-lg px-2 py-2 hover:bg-cream">Upload Video / Blog</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="w-full rounded-lg px-2 py-2 text-left text-red-700 hover:bg-cream">Logout</button></form>
        </div>
        @foreach($header as $item)
            <a href="{{ \Illuminate\Support\Str::startsWith($item->url, '/') ? url($item->url) : $item->url }}" @class(['block rounded-lg px-3 py-2.5 font-semibold hover:bg-cream', 'bg-primary text-white hover:bg-primary' => $item->highlight])>{{ $item->label }}</a>
            @foreach($item->children as $child)<a class="block px-6 py-2 text-sm" href="{{ \Illuminate\Support\Str::startsWith($child->url, '/') ? url($child->url) : $child->url }}">{{ $child->label }}</a>@endforeach
        @endforeach
    </aside>
</div>

<main id="main">
    @if($crumbs)
        <nav class="container-x pt-4 text-xs text-stone-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-primary">Home</a>
            @foreach($crumbs as $label => $link)
                / @if($link)<a href="{{ $link }}" class="hover:text-primary">{{ $label }}</a>@else<span>{{ $label }}</span>@endif
            @endforeach
        </nav>
    @endif
    @if(session('status') || $errors->any())<x-alerts class="container-x pt-4"/>@endif
    {{ $slot }}
</main>

<footer class="mt-10 bg-maroon text-white/90">
    <div class="container-x grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <img src="{{ brand_logo() }}" alt="" width="80" height="80" loading="lazy" class="size-20">
            <p class="mt-2 font-display text-gold">{{ setting('site.tagline') }}</p>
            <p class="mt-2 text-sm">{{ setting('footer.about') }}</p>
        </div>
        @foreach(['footer_1' => setting('footer.heading_1', 'Foundation'), 'footer_2' => setting('footer.heading_2', 'Get Involved'), 'footer_3' => setting('footer.heading_3', 'Policies')] as $location => $heading)
            <div>
                <h2 class="mb-3 text-lg text-gold">{{ $heading }}</h2>
                @foreach($menus[$location] ?? [] as $item)
                    <a class="block py-1 text-sm hover:text-gold" href="{{ \Illuminate\Support\Str::startsWith($item->url, '/') ? url($item->url) : $item->url }}">{{ $item->label }}</a>
                @endforeach
            </div>
        @endforeach
    </div>
    <div class="container-x flex flex-col gap-3 border-t border-white/15 py-5 text-sm sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
        <div class="space-y-1">
            @if(setting('contact.phone'))<a class="mr-4" href="tel:{{ setting('contact.phone') }}"><x-lucide-phone class="inline size-4"/> {{ setting('contact.phone') }}</a>@endif
            @if(setting('contact.email'))<a href="mailto:{{ setting('contact.email') }}"><x-lucide-mail class="inline size-4"/> {{ setting('contact.email') }}</a>@endif
            @if(setting('contact.address'))<p><x-lucide-map-pin class="inline size-4"/> {{ setting('contact.address') }}</p>@endif
        </div>
        <div class="flex gap-4">
            @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'x' => 'X'] as $key => $label)
                @if(setting('social.'.$key))<a href="{{ setting('social.'.$key) }}" rel="noopener" target="_blank" class="hover:text-gold">{{ $label }}</a>@endif
            @endforeach
        </div>
        <p class="w-full text-white/60">© {{ date('Y') }} {{ site_name() }}. All rights reserved.</p>
    </div>
</footer>

<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-gold/30 bg-white text-[11px] font-semibold lg:hidden pb-[env(safe-area-inset-bottom)]" aria-label="Quick">
    @foreach([['/', '', 'house', 'Home'], ['daily-darshan*', 'daily-darshan', 'radio', 'Live Darshan'], ['ardh-kumbh*', 'ardh-kumbh-2027', 'waves', 'Ardh Kumbh'], ['donate*', 'donate', 'heart-handshake', 'Donate'], ['account*', 'account', 'circle-user', 'Profile']] as [$pattern, $link, $icon, $label])
        @php($active = request()->is($pattern))
        <a href="{{ url($link) }}" @if($active) aria-current="page" @endif @class(['flex flex-col items-center gap-0.5 whitespace-nowrap py-2', 'text-primary' => $active, 'text-stone-600' => ! $active])>
            <x-dynamic-component :component="'lucide-'.$icon" class="size-5"/>{{ $label }}
        </a>
    @endforeach
</nav>

@if(setting('sound.enabled') === '1')
    <button type="button" data-ghanti data-src="{{ media_url(setting('sound.bell'), 'sounds/temple-bell.wav') }}" aria-label="Ring the temple bell" title="Ring the temple bell"
        class="fixed right-3 bottom-20 z-[35] grid size-14 place-items-center rounded-full border-2 border-gold bg-maroon text-gold shadow-lg lg:right-5 lg:bottom-5">
        <svg viewBox="0 0 24 24" class="size-8 origin-top" fill="currentColor" aria-hidden="true"><path d="M11 1h2v2.1a2 2 0 0 1 1 1.7V6c3 1.200 3 5.500 3.500 8.500.3 1.600 1 2.700 2 3.500H4.500c1-.8 1.700-1.900 2-3.500C7 11.500 7 7.200 10 6V4.800a2 2 0 0 1 1-1.700zM4 19h16v1.500H4zm8 2a1.600 1.600 0 1 1 0 3.200A1.600 1.600 0 0 1 12 21z"/></svg>
    </button>
@endif

@if(setting('sound.enabled') === '1')
    {{-- Shown only when the browser blocks sound on arrival: one tap is what it needs to allow the bell. --}}
    <button type="button" data-welcome hidden class="fixed inset-0 z-[60] w-full cursor-pointer bg-maroon/95 px-6 text-center text-white">
        <span class="mx-auto flex max-w-sm flex-col items-center gap-4">
            <img src="{{ brand_logo() }}" alt="" width="112" height="112" class="size-28">
            <span class="font-display text-3xl text-gold">{{ site_name() }}</span>
            <span class="rounded-full bg-primary px-6 py-3 font-semibold">Tap to ring the bell and enter</span>
        </span>
    </button>
@endif

@if(setting('analytics.ga_id'))
    <div x-data="{ choice: localStorage.getItem('smf_consent') }" x-init="if (choice === 'yes') window.loadAnalytics()">
        <div x-cloak x-show="!choice" class="fixed inset-x-3 bottom-20 z-30 card p-4 text-sm lg:left-auto lg:bottom-4 lg:w-96">
            <p>We use essential cookies. May we also use analytics cookies to improve the site? <a class="underline" href="{{ url('privacy-policy') }}">Privacy policy</a></p>
            <div class="mt-3 flex gap-2">
                <button class="btn btn-primary btn-sm" @click="choice = 'yes'; localStorage.setItem('smf_consent', 'yes'); window.loadAnalytics()">Accept</button>
                <button class="btn btn-outline btn-sm" @click="choice = 'no'; localStorage.setItem('smf_consent', 'no')">Essential only</button>
            </div>
        </div>
    </div>
    <script>window.loadAnalytics=function(){var id=@json(setting('analytics.ga_id')),s=document.createElement('script');s.async=1;s.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(id);document.head.appendChild(s);window.dataLayer=window.dataLayer||[];function g(){dataLayer.push(arguments)}g('js',new Date());g('config',id)}</script>
@endif
</body>
</html>
