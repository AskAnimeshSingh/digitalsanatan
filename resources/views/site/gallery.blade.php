<x-layout :title="$title" :crumbs="[$title => null]">
    <div class="container-x section">
        <x-heading :title="$title" :level="1"/>
        @if($items->isEmpty())<x-empty>Content will appear here soon.</x-empty>@endif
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
    </div>
</x-layout>
