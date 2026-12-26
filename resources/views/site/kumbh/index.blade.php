@php($emergency = $updates->firstWhere('type', 'emergency'))
<x-layout title="Ardh Kumbh 2027 Haridwar" :description="setting('kumbh.hero_subtitle')" :image="media_url(setting('kumbh.hero_image'))" :crumbs="['Ardh Kumbh 2027' => null]"
    :schema="$faqs->isNotEmpty() ? [['@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->all()]] : []">
    <section class="relative hero-pattern text-white">
        @if(setting('kumbh.hero_image'))<img src="{{ media_url(setting('kumbh.hero_image')) }}" alt="Ardh Kumbh on the Ganga at Haridwar" fetchpriority="high" class="absolute inset-0 size-full object-cover"><div class="absolute inset-0 bg-black/55"></div>@endif
        <div class="container-x relative py-14 text-center sm:py-24">
            <p class="font-display text-gold">॥ हर हर गंगे ॥</p>
            <h1 class="mt-2 text-4xl sm:text-6xl">{{ setting('kumbh.hero_title') }}</h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-white/90">{{ setting('kumbh.hero_subtitle') }}</p>
            <div class="mt-7 flex flex-wrap justify-center gap-3">
                <a class="btn btn-gold" href="{{ route('kumbh.register') }}?type=protocol"><x-lucide-shield-check class="size-4"/> Request protocol assistance</a>
                <a class="btn btn-primary" href="{{ route('kumbh.register') }}">Register your visit</a>
                <a class="btn btn-outline" href="{{ route('kumbh.track') }}">Track request</a>
            </div>
        </div>
    </section>
    <nav class="sticky top-16 z-30 border-b border-gold/30 bg-ivory/95 shadow-sm backdrop-blur lg:top-20" aria-label="Kumbh sections" data-section-nav>
        <div class="container-x flex gap-2 overflow-x-auto py-2 text-sm font-semibold whitespace-nowrap [scrollbar-width:none] [&::-webkit-scrollbar]:hidden lg:justify-center">
            @foreach(['protocol' => 'Protocol', 'dates' => 'Snan Dates', 'about' => 'About', 'seva' => 'Seva', 'updates' => 'Updates', 'travel' => 'Travel & Stay', 'temples' => 'Temples', 'faq' => 'FAQ'] as $id => $label)
                <a href="#{{ $id }}" class="shrink-0 rounded-full border border-gold/40 bg-white px-4 py-1.5 text-maroon transition hover:border-primary aria-[current=true]:border-maroon aria-[current=true]:bg-maroon aria-[current=true]:text-white">{{ $label }}</a>
            @endforeach
        </div>
    </nav>
    @if($emergency)<div class="container-x pt-4"><div class="rounded-xl border-2 border-red-600 bg-red-50 p-4"><strong class="text-red-800"><x-lucide-siren class="inline size-4"/> {{ $emergency->title }}</strong><div class="prose-content text-sm">{!! $emergency->body !!}</div></div></div>@endif

    <section id="protocol" class="section scroll-mt-32">
        <div class="container-x">
            <x-heading title="Protocol Assistance" subtitle="A coordinator helps your family plan and complete the pilgrimage. It is guidance and coordination, not a government pass."/>
            <ol class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([['clipboard-list', 'Send your request', 'Tell us your group size, arrival and needs.'], ['phone-call', 'We call you', 'We confirm your plan and assign a coordinator.'], ['map-pin', 'Arrive in Haridwar', 'Meet as agreed and get guidance for your snan day.'], ['search-check', 'Track any time', 'Check status with your Registration ID and mobile.']] as $n => [$icon, $step, $text])
                    <li class="card flex gap-3 p-4"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-cream text-primary"><x-dynamic-component :component="'lucide-'.$icon" class="size-5"/></span><div><strong class="block text-maroon">{{ $n + 1 }}. {{ $step }}</strong><span class="text-sm">{{ $text }}</span></div></li>
                @endforeach
            </ol>
            <div class="mt-5 grid gap-5 lg:grid-cols-2">
                <div class="card border-l-4 border-l-primary p-6">
                    <h3 class="font-display text-xl text-maroon">What we help with</h3>
                    <ul class="mt-3 space-y-2">@foreach(array_filter(array_map('trim', explode("\n", (string) setting('kumbh.protocol_services')))) as $line)<li class="flex gap-2"><x-lucide-check class="mt-1 size-4 shrink-0 text-primary"/><span>{{ $line }}</span></li>@endforeach</ul>
                    @if($protocolFee)<p class="mt-4 rounded-xl bg-cream p-3 text-sm">Protocol assistance charge: <strong class="text-maroon">{{ money($protocolFee) }} per person</strong></p>@endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a class="btn btn-primary" href="{{ route('kumbh.register') }}?type=protocol">Request protocol assistance</a>
                        <a class="btn btn-outline" href="{{ route('kumbh.track') }}">Track request</a>
                    </div>
                </div>
                <div class="card p-6">
                    <h3 class="font-display text-xl text-maroon">What we do not provide</h3>
                    <ul class="mt-3 space-y-2">@foreach(array_filter(array_map('trim', explode("\n", (string) setting('kumbh.protocol_excludes')))) as $line)<li class="flex gap-2"><x-lucide-x class="mt-1 size-4 shrink-0 text-red-700"/><span>{{ $line }}</span></li>@endforeach</ul>
                </div>
                <div class="card p-6">
                    <h3 class="font-display text-xl text-maroon">Visitor guidelines</h3>
                    <ul class="mt-3 space-y-2">@foreach(array_filter(array_map('trim', explode("\n", (string) setting('kumbh.protocol')))) as $line)<li class="flex gap-2"><x-lucide-shield-check class="mt-1 size-4 shrink-0 text-primary"/><span>{{ $line }}</span></li>@endforeach</ul>
                </div>
                <div class="card p-6">
                    <h3 class="font-display text-xl text-maroon">Safety advisory</h3>
                    <p class="mt-3 whitespace-pre-line">{{ setting('kumbh.safety') }}</p>
                    <a class="btn btn-outline mt-4" href="{{ route('enquiry.contact') }}">Contact and assistance</a>
                </div>
            </div>
        </div>
    </section>

    <section id="about" class="section scroll-mt-32">
        <div class="container-x grid gap-5 md:grid-cols-3">
            @foreach(['intro' => ['What is Ardh Kumbh', 'sparkles'], 'significance' => ['Religious significance', 'flame'], 'sangam' => ['Haridwar and Har Ki Pauri', 'waves']] as $key => [$label, $icon])
                <div class="card p-6"><x-dynamic-component :component="'lucide-'.$icon" class="size-7 text-primary"/><h2 class="mt-2 text-xl text-maroon">{{ $label }}</h2><p class="mt-2 whitespace-pre-line text-sm">{{ setting('kumbh.'.$key) }}</p></div>
            @endforeach
        </div>
    </section>

    <section id="dates" class="section scroll-mt-32 bg-cream">
        <div class="container-x">
            <x-heading title="Bathing Dates and Festival Calendar" subtitle="Only dates verified against official notifications are shown."/>
            @if($dates->isEmpty())
                <x-empty>Official dates will be published here after verification. Register your visit to be informed.</x-empty>
            @else
                <div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Occasion</th><th>Type</th><th>Source</th></tr></thead><tbody>
                    @foreach($dates as $d)<tr @class(['opacity-50' => $d->date->isPast()])><td class="whitespace-nowrap font-semibold">{{ $d->date->format('d M Y, D') }}</td><td>{{ $d->title }}<span class="block text-xs text-stone-500">{{ $d->description }}</span></td><td class="capitalize">{{ $d->kind }}</td><td>@if($d->source_url)<a class="text-primary underline" href="{{ $d->source_url }}" rel="noopener" target="_blank">Official</a>@endif</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </div>
    </section>

    <section id="seva" class="section scroll-mt-32">
        <div class="container-x">
            <x-heading title="Ganga Puja and Seva" subtitle="Sankalp seva, Ganga puja, Ganga Aarti, annadan and gau seva"/>
            @if($services->isEmpty())<x-empty>Seva bookings will open soon.</x-empty>@endif
            <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">@foreach($services as $s)<x-card :href="$s->url()" :title="$s->title" :image="$s->image" :text="$s->excerpt" :price="$s->min_price" cta="Book"/>@endforeach</div>
            @if($campaigns->isNotEmpty())<h3 class="mt-10 mb-4 text-2xl text-maroon">Kumbh donation campaigns</h3><div class="grid gap-4 sm:grid-cols-3">@foreach($campaigns as $c)<x-campaign :campaign="$c"/>@endforeach</div>@endif
        </div>
    </section>

    <section id="updates" class="section scroll-mt-32 bg-cream">
        <div class="container-x">
            <x-heading title="Live Updates and Advisories" :link="route('kumbh.updates')"/>
            @forelse($updates as $u)
                <article class="card mb-3 p-4"><div class="flex flex-wrap items-center gap-2 text-xs"><span class="badge">{{ \App\Models\KumbhUpdate::TYPES[$u->type] ?? '' }}</span><time class="text-stone-500">{{ $u->published_at->format('d M Y, h:i A') }}</time></div><h3 class="mt-1 text-lg">{{ $u->title }}</h3><div class="prose-content text-sm">{!! $u->body !!}</div>@if($u->source_url)<a class="text-xs text-primary underline" href="{{ $u->source_url }}" rel="noopener" target="_blank">Official source</a>@endif</article>
            @empty <x-empty>Updates will appear here.</x-empty> @endforelse
        </div>
    </section>

    <section id="travel" class="section scroll-mt-32 bg-cream">
        <div class="container-x grid gap-5 md:grid-cols-2">
            <div class="card p-6"><h2 class="text-xl text-maroon"><x-lucide-train-front class="inline size-5"/> Travel</h2><p class="mt-2 whitespace-pre-line text-sm">{{ setting('kumbh.travel') }}</p></div>
            <div class="card p-6"><h2 class="text-xl text-maroon"><x-lucide-bed-double class="inline size-5"/> Accommodation</h2><p class="mt-2 whitespace-pre-line text-sm">{{ setting('kumbh.accommodation') }}</p></div>
        </div>
    </section>

    <section id="temples" class="section scroll-mt-32">
        <div class="container-x">
            <x-heading title="Temples of Haridwar"/>
            <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-4">@foreach($temples as $t)<x-card :href="route('temples.show', $t->slug)" :title="$t->name" :image="$t->image" :meta="$t->city"/>@endforeach</div>
            @if($events->isNotEmpty())<h3 class="mt-10 mb-4 text-2xl text-maroon">Ganga Aarti and religious ceremonies</h3><div class="grid gap-4 sm:grid-cols-3">@foreach($events as $e)<x-card :href="route('events.show', $e->slug)" :title="$e->title" :image="$e->image" :badge="$e->starts_at->format('d M Y')"/>@endforeach</div>@endif
        </div>
    </section>

    <section id="faq" class="section scroll-mt-32 bg-cream">
        <div class="container-x max-w-4xl"><x-heading title="Ardh Kumbh Questions"/><x-faqs :faqs="$faqs"/></div>
    </section>
</x-layout>
