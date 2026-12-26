@props(['url', 'title' => 'Video'])
@if($embed = embed_url($url))
    <div class="aspect-video overflow-hidden rounded-2xl bg-black"><iframe src="{{ $embed }}" title="{{ $title }}" loading="lazy" class="size-full" allow="accelerometer; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
@elseif($url)
    @if(preg_match('/\.(mp4|webm)$/i', $url))
        <video controls preload="none" playsinline class="w-full rounded-2xl bg-black" src="{{ media_url($url) }}"></video>
    @else
        <a class="btn btn-outline" href="{{ $url }}" target="_blank" rel="noopener">Watch video</a>
    @endif
@endif
