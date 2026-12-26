@props(['href', 'title', 'image' => null, 'badge' => null, 'meta' => null, 'text' => null, 'price' => null, 'cta' => null])
<a href="{{ $href }}" {{ $attributes->class('card-link') }}>
    <x-img :path="$image" :alt="$title" class="aspect-[4/3] w-full"/>
    <div class="flex flex-1 flex-col p-4">
        @if($badge)<span class="badge mb-2 self-start">{{ $badge }}</span>@endif
        <h3 class="text-lg leading-snug text-ink">{{ $title }}</h3>
        @if($meta)<p class="mt-1 text-xs text-stone-500">{{ $meta }}</p>@endif
        @if($text)<p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ $text }}</p>@endif
        {{ $slot }}
        <div class="mt-auto flex items-center justify-between pt-3">
            <span class="font-bold text-maroon">@if($price !== null)<span class="text-xs font-normal text-stone-500">From </span>{{ money($price) }}@endif</span>
            @if($cta)<span class="btn btn-primary btn-sm">{{ $cta }}</span>@endif
        </div>
    </div>
</a>
