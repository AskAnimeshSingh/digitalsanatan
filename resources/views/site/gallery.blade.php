<x-layout :title="$title" :crumbs="[$title => null]">
    <div class="container-x section">
        <x-heading :title="$title" :level="1"/>
        @if($items->isEmpty() && empty($shared?->count()))<x-empty>Content will appear here soon.</x-empty>@endif
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $item)
                <figure class="card overflow-hidden">
                    @if($item->type === 'video')<x-video :url="$item->video_url" :title="$item->title"/>
                    @else<a href="{{ media_url($item->image) }}" target="_blank"><x-img :path="$item->image" :alt="$item->title" class="aspect-[4/3] w-full"/></a>@endif
                    <figcaption class="p-3 text-sm font-semibold">{{ $item->title }}</figcaption>
                </figure>
            @endforeach
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
        @if(! empty($shared?->count()))
            <h2 class="mt-8 mb-4 text-2xl text-maroon">Shared by our community</h2>
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">@foreach($shared as $post)<x-reel :post="$post"/>@endforeach</div>
        @endif
    </div>
</x-layout>
