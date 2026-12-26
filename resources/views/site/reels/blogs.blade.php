<x-layout title="Blogs" description="Stories and experiences written by our readers." :crumbs="['Blogs' => null]">
    <div class="container-x section">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <x-heading title="Blogs" subtitle="Stories and experiences from our community" :level="1"/>
            <a class="btn btn-primary" href="{{ route('reels.create') }}?kind=blog"><x-lucide-pen-line class="size-4"/> Write a blog</a>
        </div>
        @if($posts->isEmpty())<x-empty>No blogs yet. Be the first to write one.</x-empty>@endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($posts as $post)<x-card :href="route('blogs.show', $post->id)" :title="$post->title" :image="$post->path" :text="\Illuminate\Support\Str::limit($post->body, 120)" cta="Read"/>@endforeach
        </div>
        <div class="mt-6">{{ $posts->links() }}</div>
    </div>
</x-layout>
