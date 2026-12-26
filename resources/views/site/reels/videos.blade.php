<x-layout title="Videos" description="Watch videos and share your own." :crumbs="['Videos' => null]">
    <div class="container-x section">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <x-heading title="Videos" subtitle="Watch and share your moments" :level="1"/>
            <a class="btn btn-primary" href="{{ route('reels.create') }}"><x-lucide-upload class="size-4"/> Upload your video</a>
        </div>
        @if($posts->isEmpty() && $featured->isEmpty())<x-empty>No videos yet. Be the first to share one.</x-empty>@endif
        @if($posts->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">@foreach($posts as $post)<x-reel :post="$post"/>@endforeach</div>
            <div class="mt-6">{{ $posts->links() }}</div>
        @endif
        @if($featured->isNotEmpty())
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($featured as $item)<figure class="card overflow-hidden"><x-video :url="$item->video_url" :title="$item->title"/><figcaption class="p-3 text-sm font-semibold">{{ $item->title }}</figcaption></figure>@endforeach
            </div>
        @endif
    </div>
</x-layout>
