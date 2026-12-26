@php($faqItems = $sections->firstWhere('type', 'faqs')?->items ?? collect())
<x-layout :schema="$faqItems->isNotEmpty() ? [['@type' => 'FAQPage', 'mainEntity' => $faqItems->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->all()]] : []">
    <h1 class="sr-only">{{ site_name() }}</h1>
    @foreach($sections as $s)
        @switch($s->type)
            @case('hero')
                @if($s->items->isNotEmpty())
                    <section x-data="{ i: 0, n: {{ $s->items->count() }} }" x-init="n > 1 && setInterval(() => i = (i + 1) % n, 6000)" class="relative">
                        @foreach($s->items as $k => $banner)
                            <div x-show="i === {{ $k }}" @if($k) x-cloak @endif class="relative hero-pattern text-white">
                                @if($banner->image)
                                    <picture>
                                        @if($banner->mobile_image)<source media="(max-width: 639px)" srcset="{{ media_url($banner->mobile_image) }}">@endif
                                        <img src="{{ media_url($banner->image) }}" alt="" @if($k === 0) fetchpriority="high" @else loading="lazy" @endif class="absolute inset-0 size-full object-cover">
                                    </picture>
                                    <div class="absolute inset-0 bg-gradient-to-b from-black/60 via-black/20 to-transparent sm:bg-gradient-to-r sm:from-black/70 sm:via-black/35 sm:to-black/0"></div>
                                @endif
                                <div class="container-x relative flex min-h-[30rem] flex-col justify-start py-8 sm:min-h-[26rem] sm:justify-center sm:py-12">
                                    <h2 class="max-w-2xl text-3xl sm:text-5xl">{{ $banner->title }}</h2>
                                    @if($banner->subtitle)<p class="mt-3 max-w-xl text-lg text-white/90">{{ $banner->subtitle }}</p>@endif
                                    @if($banner->button_url)<a href="{{ \Illuminate\Support\Str::startsWith($banner->button_url, '/') ? url($banner->button_url) : $banner->button_url }}" class="btn btn-gold mt-6 self-start">{{ $banner->button_label ?: 'Explore' }}</a>@endif
                                </div>
                            </div>
                        @endforeach
                        @if($s->items->count() > 1)
                            <div class="absolute inset-x-0 bottom-3 flex justify-center gap-2">
                                @foreach($s->items as $k => $banner)<button @click="i = {{ $k }}" :class="i === {{ $k }} ? 'w-6 bg-gold' : 'w-2 bg-white/60'" class="h-2 rounded-full transition-all" aria-label="Banner {{ $k + 1 }}"></button>@endforeach
                            </div>
                        @endif
                    </section>
                @else
                    <section class="hero-pattern text-white">
                        <div class="container-x grid items-center gap-8 py-10 sm:py-16 md:grid-cols-[1.4fr_1fr]">
                            <div class="text-center md:text-left">
                                <p class="font-display text-xl text-gold">॥ {{ setting('site.tagline') }} ॥</p>
                                <p class="mt-3 font-display text-3xl sm:text-5xl">Ardh Kumbh 2027, Haridwar</p>
                                <p class="mx-auto mt-3 max-w-xl text-white/85 md:mx-0">{{ setting('footer.about') }}</p>
                                <div class="mt-6 flex flex-wrap justify-center gap-3 md:justify-start">
                                    {{-- <a class="btn btn-primary" href="{{ route('pujas.index') }}"><x-lucide-flame class="size-4"/> Book a Puja</a> --}}
                                    <a class="btn btn-gold" href="{{ route('kumbh.index') }}"><x-lucide-waves class="size-4"/> Ardh Kumbh 2027</a>
                                    <a class="btn btn-outline" href="{{ route('donate.index') }}">Donate</a>
                                </div>
                            </div>
                            <img src="{{ brand_logo() }}" alt="" width="360" height="360" fetchpriority="high" class="mx-auto w-56 sm:w-80 drop-shadow-2xl">
                        </div>
                    </section>
                @endif
                @break

            @case('notices')
                @if($s->items->isNotEmpty())
                    <section class="border-b border-gold/30 bg-cream py-4">
                        <div class="container-x flex gap-3 overflow-x-auto">
                            @foreach($s->items as $a)
                                <a href="{{ route('announcements.show', $a->id) }}" class="card flex min-w-72 flex-1 items-center gap-3 p-3">
                                    <x-lucide-bell-ring class="size-5 shrink-0 text-primary"/><span class="text-sm font-semibold">{{ $a->title }}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
                @break

            @case('kumbh')
                <section class="section hero-pattern text-white">
                    <div class="container-x grid gap-8 md:grid-cols-2 md:items-center">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-widest text-gold">Har Ki Pauri · Haridwar</p>
                            <h2 class="mt-2 text-3xl sm:text-4xl">{{ $s->heading }}</h2>
                            <p class="mt-3 text-white/85">{{ $s->subheading }}</p>
                            <div class="mt-5 flex flex-wrap gap-3">
                                <a class="btn btn-gold" href="{{ route('kumbh.index') }}">Explore the portal</a>
                                <a class="btn btn-outline" href="{{ route('kumbh.register') }}">Register your visit</a>
                            </div>
                        </div>
                        <div class="grid gap-3">
                            @forelse($s->items as $d)
                                <div class="rounded-xl bg-white/10 p-4"><p class="text-gold font-bold">{{ $d->date->format('d M Y') }}</p><p>{{ $d->title }}</p></div>
                            @empty
                                <div class="rounded-xl bg-white/10 p-5 text-white/90">Bathing dates will be published here after they are verified against official notifications.</div>
                            @endforelse
                        </div>
                    </div>
                </section>
                @break

            @case('reels')
                <section class="section">
                    <div class="container-x">
                        <x-heading :title="$s->heading" :subtitle="$s->subheading" :link="route('videos')"/>
                        @if($s->items->isNotEmpty())
                            <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                                @foreach($s->items->take(8) as $item)
                                    @if($item instanceof \App\Models\CommunityPost)<x-reel :post="$item"/>
                                    @else<figure class="card overflow-hidden"><x-video :url="$item->video_url" :title="$item->title"/><figcaption class="p-3 text-sm font-semibold">{{ $item->title }}</figcaption></figure>@endif
                                @endforeach
                            </div>
                        @endif
                        <div class="text-center"><a class="btn btn-primary" href="{{ route('reels.create') }}"><x-lucide-upload class="size-4"/> Upload your video</a></div>
                    </div>
                </section>
                @break

            @case('content')
                <section class="section">
                    <div class="container-x">
                        <div class="card grid overflow-hidden md:grid-cols-2">
                            <x-img :path="$s->image" :alt="$s->heading" class="h-56 w-full md:h-full md:min-h-64 {{ $loop->even ? 'md:order-2' : '' }}"/>
                            <div class="p-6 sm:p-10">
                                <h2 class="text-2xl sm:text-3xl text-maroon">{{ $s->heading }}</h2>
                                @if($s->subheading)<p class="mt-1 font-semibold text-primary">{{ $s->subheading }}</p>@endif
                                <div class="prose-content mt-3">{!! $s->body !!}</div>
                                @if($s->button_url)<a class="btn btn-primary mt-2" href="{{ \Illuminate\Support\Str::startsWith($s->button_url, '/') ? url($s->button_url) : $s->button_url }}">{{ $s->button_label ?: 'Know more' }}</a>@endif
                            </div>
                        </div>
                    </div>
                </section>
                @break

            @case('app')
                <section class="section bg-cream">
                    <div class="container-x text-center">
                        <x-heading :title="$s->heading" :subtitle="$s->subheading" class="justify-center"/>
                        <div class="flex justify-center gap-3">
                            @if(setting('app.android_url'))<a class="btn btn-maroon" href="{{ setting('app.android_url') }}">Get it on Google Play</a>@endif
                            @if(setting('app.ios_url'))<a class="btn btn-maroon" href="{{ setting('app.ios_url') }}">Download on the App Store</a>@endif
                        </div>
                    </div>
                </section>
                @break

            @case('newsletter')
                <section class="section">
                    <div class="container-x">
                        <div class="card mx-auto max-w-2xl p-6 text-center sm:p-10">
                            <h2 class="text-2xl text-maroon">{{ $s->heading }}</h2>
                            <p class="text-stone-600">{{ $s->subheading }}</p>
                            <form method="post" action="{{ route('newsletter') }}" class="mt-4 flex flex-col gap-2 sm:flex-row">@csrf
                                <input class="input" type="email" name="email" required placeholder="Your email">
                                <button class="btn btn-primary" data-once>Subscribe</button>
                            </form>
                        </div>
                    </div>
                </section>
                @break

            @default
                @if($s->items?->isNotEmpty())
                    @php($more = ['temples' => route('temples.index'), 'pujas' => route('pujas.index'), 'chadhava' => route('chadhava.index'), 'campaigns' => route('donate.index'), 'darshan' => route('darshan.index'), 'events' => route('events.index'), 'articles' => route('library.index'), 'testimonials' => route('testimonials'), 'faqs' => route('faqs')][$s->type] ?? null)
                    <section class="section">
                        <div class="container-x">
                            <x-heading :title="$s->heading" :subtitle="$s->subheading" :link="$more"/>
                            @if($s->type === 'faqs')
                                <x-faqs :faqs="$s->items"/>
                            @else
                                <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-4">
                                    @foreach($s->items as $item)
                                        @switch($s->type)
                                            @case('temples') <x-card :href="route('temples.show', $item->slug)" :title="$item->name" :image="$item->image" :meta="$item->city.', '.$item->state" :badge="$item->deity?->name" cta="View"/> @break
                                            @case('pujas') @case('chadhava') <x-card :href="$item->url()" :title="$item->title" :image="$item->image" :meta="$item->temple?->name" :price="$item->min_price" cta="Book"/> @break
                                            @case('campaigns') <x-campaign :campaign="$item"/> @break
                                            @case('darshan') <x-card :href="route('darshan.show', $item->id)" :title="$item->title" :image="$item->image" :meta="$item->date->format('d M Y')"/> @break
                                            @case('events') <x-card :href="route('events.show', $item->slug)" :title="$item->title" :image="$item->image" :badge="$item->starts_at->format('d M Y')" :meta="$item->location"/> @break
                                            @case('articles') <x-card :href="route('library.show', $item->slug)" :title="$item->title" :image="$item->image" :text="$item->excerpt" :badge="\App\Models\Article::CATEGORIES[$item->category] ?? null"/> @break
                                            @case('testimonials')
                                                <figure class="card p-5"><p class="text-gold" aria-label="{{ $item->rating }} of 5">{{ str_repeat('★', $item->rating) }}</p><blockquote class="mt-2 text-sm">“{{ $item->message }}”</blockquote><figcaption class="mt-3 text-sm font-semibold">{{ $item->name }} <span class="font-normal text-stone-500">{{ $item->city }}</span></figcaption></figure>
                                                @break
                                        @endswitch
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                @endif
        @endswitch
    @endforeach
</x-layout>
