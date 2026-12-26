<x-layout :title="$temple->name.', '.$temple->city" :description="$temple->excerpt" :model="$temple" :image="media_url($temple->image)" :crumbs="['Temples' => route('temples.index'), $temple->name => null]"
    :schema="[['@type' => 'PlaceOfWorship', 'name' => $temple->name, 'description' => $temple->excerpt, 'image' => media_url($temple->image), 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $temple->address, 'addressLocality' => $temple->city, 'addressRegion' => $temple->state, 'addressCountry' => 'IN'], 'geo' => $temple->latitude ? ['@type' => 'GeoCoordinates', 'latitude' => $temple->latitude, 'longitude' => $temple->longitude] : null]]">
    <div class="container-x section">
        <x-img :path="$temple->image" :alt="$temple->name" :eager="true" sizes="100vw" class="h-56 w-full rounded-2xl sm:h-96"/>
        <div class="mt-5 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-3xl sm:text-4xl text-maroon">{{ $temple->name }}</h1>
                <p class="text-stone-600"><x-lucide-map-pin class="inline size-4"/> {{ $temple->city }}, {{ $temple->state }} @if($temple->deity)· {{ $temple->deity->name }}@endif</p>
            </div>
            <div class="flex gap-2">
                <form method="post" action="{{ route('account.favorite', ['temple', $temple->id]) }}">@csrf<button class="btn btn-outline btn-sm"><x-lucide-heart class="size-4"/> Favorite</button></form>
                <button type="button" class="btn btn-outline btn-sm" data-share><x-lucide-share-2 class="size-4"/> Share</button>
            </div>
        </div>
        <div class="mt-6 grid gap-6 lg:grid-cols-[2fr_1fr]">
            <div class="min-w-0">
                <p class="text-lg">{{ $temple->excerpt }}</p>
                @if($temple->history)<h2 class="mt-6 text-2xl text-maroon">History</h2><div class="prose-content">{!! $temple->history !!}</div>@endif
                @if($temple->significance)<h2 class="mt-6 text-2xl text-maroon">Religious significance</h2><div class="prose-content">{!! $temple->significance !!}</div>@endif
                @if($temple->gallery)<h2 class="mt-6 mb-3 text-2xl text-maroon">Gallery</h2><div class="grid grid-cols-2 gap-3 sm:grid-cols-3">@foreach($temple->gallery as $g)<a href="{{ media_url($g) }}" target="_blank"><x-img :path="$g" :alt="$temple->name" class="aspect-square w-full rounded-xl"/></a>@endforeach</div>@endif
                @if($temple->video_url)<div class="mt-6"><x-video :url="$temple->video_url" :title="$temple->name"/></div>@endif
            </div>
            <aside class="space-y-4">
                @if($temple->timings)<div class="card p-4"><h2 class="text-lg text-maroon"><x-lucide-clock class="inline size-4"/> Timings</h2><p class="mt-1 whitespace-pre-line text-sm">{{ $temple->timings }}</p></div>@endif
                <div class="card p-4 text-sm">
                    <h2 class="text-lg text-maroon">Location and contact</h2>
                    <p>{{ $temple->address }}</p>
                    @if($temple->phone)<p><a href="tel:{{ $temple->phone }}">{{ $temple->phone }}</a></p>@endif
                    @if($temple->email)<p><a href="mailto:{{ $temple->email }}">{{ $temple->email }}</a></p>@endif
                    <a class="btn btn-outline btn-sm mt-3" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($temple->latitude ? $temple->latitude.','.$temple->longitude : $temple->name.' '.$temple->city) }}">Open in Google Maps</a>
                </div>
            </aside>
        </div>
        @foreach(['puja' => 'Available Puja', 'chadhava' => 'Available Chadhava', 'kumbh' => 'Available Seva'] as $type => $label)
            @if(isset($services[$type]))
                <h2 class="mt-10 mb-4 text-2xl text-maroon">{{ $label }}</h2>
                <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-4">@foreach($services[$type] as $s)<x-card :href="$s->url()" :title="$s->title" :image="$s->image" :price="$s->min_price" cta="Book"/>@endforeach</div>
            @endif
        @endforeach
        @if($events->isNotEmpty())
            <h2 class="mt-10 mb-4 text-2xl text-maroon">Upcoming events</h2>
            <div class="grid gap-4 sm:grid-cols-3">@foreach($events as $e)<x-card :href="route('events.show', $e->slug)" :title="$e->title" :image="$e->image" :badge="$e->starts_at->format('d M Y')"/>@endforeach</div>
        @endif
    </div>
</x-layout>
