@props(['title', 'subtitle' => null, 'link' => null, 'linkLabel' => 'View all', 'level' => 2])
<div class="mb-6 flex items-end justify-between gap-4">
    <div>
        <h{{ $level }} class="text-2xl sm:text-3xl text-maroon">{{ $title }}</h{{ $level }}>
        <span class="mt-1 block h-1 w-16 rounded bg-gradient-to-r from-primary to-gold"></span>
        @if($subtitle)<p class="mt-2 text-stone-600">{{ $subtitle }}</p>@endif
    </div>
    @if($link)<a href="{{ $link }}" class="shrink-0 text-sm font-semibold text-primary">{{ $linkLabel }} →</a>@endif
</div>
