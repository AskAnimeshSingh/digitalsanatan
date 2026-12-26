<x-layout :title="$page->title" :description="$page->excerpt ?: $page->body" :model="$page" :image="media_url($page->image)" :crumbs="[$page->title => null]">
    <article class="container-x section max-w-4xl">
        <x-heading :title="$page->title" :level="1"/>
        @if($page->image)<x-img :path="$page->image" :alt="$page->title" :eager="true" class="mb-6 max-h-96 w-full rounded-2xl"/>@endif
        <div class="prose-content">{!! $page->body !!}</div>

        @foreach($page->blocks ?? [] as $b)
            <section class="mt-8">
                @if(!empty($b['heading']))<h2 class="mb-3 text-2xl text-maroon">{{ $b['heading'] }}</h2>@endif
                @switch($b['type'] ?? 'text')
                    @case('image_text')
                        <div class="grid gap-4 md:grid-cols-2"><x-img :path="$b['image'] ?? null" :alt="$b['heading'] ?? ''" class="w-full rounded-2xl"/><p class="whitespace-pre-line">{{ $b['text'] ?? '' }}</p></div>
                        @break
                    @case('gallery')
                        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
                            @foreach(\App\Models\GalleryItem::where('is_active', true)->where('type', 'photo')->when($b['label'] ?? null, fn ($q, $v) => $q->where('album', $v))->limit(12)->get() as $g)<x-img :path="$g->image" :alt="$g->title" class="aspect-square w-full rounded-xl"/>@endforeach
                        </div>
                        @break
                    @case('video') <x-video :url="$b['url'] ?? null"/> @break
                    @case('cta')
                        <div class="card hero-pattern p-6 text-center text-white"><p>{{ $b['text'] ?? '' }}</p>@if(!empty($b['url']))<a class="btn btn-gold mt-3" href="{{ \Illuminate\Support\Str::startsWith($b['url'], '/') ? url($b['url']) : $b['url'] }}">{{ $b['label'] ?: 'Know more' }}</a>@endif</div>
                        @break
                    @case('faqs') <x-faqs :faqs="\App\Models\Faq::where('is_active', true)->when($b['label'] ?? null, fn ($q, $v) => $q->where('topic', $v))->orderBy('sort_order')->get()"/> @break
                    @case('testimonials')
                        <div class="grid gap-3 md:grid-cols-2">@foreach(\App\Models\Testimonial::where('is_active', true)->orderBy('sort_order')->limit(6)->get() as $t)<figure class="card p-4"><blockquote>“{{ $t->message }}”</blockquote><figcaption class="mt-2 font-semibold">{{ $t->name }}</figcaption></figure>@endforeach</div>
                        @break
                    @case('services')
                        <div class="grid gap-4 sm:grid-cols-3">@foreach(\App\Models\Service::active()->ofType('puja')->where('is_featured', true)->limit(6)->get() as $sv)<x-card :href="$sv->url()" :title="$sv->title" :image="$sv->image" cta="Book"/>@endforeach</div>
                        @break
                    @case('temples')
                        <div class="grid gap-4 sm:grid-cols-3">@foreach(\App\Models\Temple::active()->where('is_featured', true)->limit(6)->get() as $tm)<x-card :href="route('temples.show', $tm->slug)" :title="$tm->name" :image="$tm->image" :meta="$tm->city"/>@endforeach</div>
                        @break
                    @case('campaigns')
                        <div class="grid gap-4 sm:grid-cols-3">@foreach(\App\Models\DonationCampaign::open()->withRaised()->limit(3)->get() as $c)<x-campaign :campaign="$c"/>@endforeach</div>
                        @break
                    @default <p class="whitespace-pre-line">{{ $b['text'] ?? '' }}</p>
                @endswitch
            </section>
        @endforeach
    </article>
</x-layout>
