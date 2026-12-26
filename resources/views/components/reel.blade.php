@props(['post'])
<figure class="card flex flex-col overflow-hidden">
    <div class="aspect-[9/16] bg-ink">
        @if($post->type === 'video')
            <video src="{{ media_url($post->path) }}" controls playsinline preload="none" class="size-full object-contain" aria-label="{{ $post->title }}"></video>
        @else
            <x-img :path="$post->path" :alt="$post->title" class="size-full object-contain"/>
        @endif
    </div>
    <figcaption class="p-3 text-sm">
        <strong class="block break-words">{{ $post->title }}</strong>
        @if($post->caption)<span class="block break-words text-stone-600">{{ $post->caption }}</span>@endif
        <span class="text-xs text-stone-500">by {{ \Illuminate\Support\Str::before($post->user?->name ?? 'Devotee', ' ') }}</span>
    </figcaption>
</figure>
