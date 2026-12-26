<x-layout :title="$package->title" :description="$package->excerpt" :model="$package" :image="media_url($package->image)" :crumbs="['Tirth Yatra' => route('yatra.index'), $package->title => null]">
    <article class="container-x section max-w-4xl">
        <x-img :path="$package->image" :alt="$package->title" :eager="true" class="aspect-video w-full rounded-2xl"/>
        <h1 class="mt-5 text-3xl text-maroon">{{ $package->title }}</h1>
        <p class="text-stone-600">{{ $package->destination }} @if($package->duration)· {{ $package->duration }}@endif @if($package->starting_price)· from {{ money($package->starting_price) }}@endif</p>
        @foreach(['description' => 'Overview', 'itinerary' => 'Itinerary', 'accommodation' => 'Accommodation', 'transport' => 'Transport'] as $field => $label)
            @if($package->{$field})<h2 class="mt-6 text-2xl text-maroon">{{ $label }}</h2><div class="prose-content">{!! $package->{$field} !!}</div>@endif
        @endforeach
        <div class="mt-6 flex gap-3"><a class="btn btn-primary" href="{{ route('enquiry.yatra') }}">Enquire / group booking</a><a class="btn btn-outline" href="{{ route('enquiry.callback') }}">Request callback</a></div>
    </article>
</x-layout>
