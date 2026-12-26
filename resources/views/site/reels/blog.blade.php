<x-layout :title="$post->title" :description="\Illuminate\Support\Str::limit($post->body, 155)" :crumbs="['Blogs' => route('blogs.index'), $post->title => null]">
    <article class="container-x section max-w-3xl">
        <h1 class="break-words text-3xl text-maroon">{{ $post->title }}</h1>
        <p class="mt-1 text-sm text-stone-500">by {{ \Illuminate\Support\Str::before($post->user?->name ?? 'Reader', ' ') }} · {{ $post->approved_at?->format('d M Y') }}</p>
        @if($post->path)<x-img :path="$post->path" :alt="$post->title" class="mt-4 w-full rounded-2xl" :eager="true"/>@endif
        <div class="mt-5 whitespace-pre-line break-words text-lg leading-relaxed">{{ $post->body }}</div>
    </article>
</x-layout>
