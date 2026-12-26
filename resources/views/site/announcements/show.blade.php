<x-layout :title="$announcement->title" :description="$announcement->body" :crumbs="['Announcements' => route('announcements.index'), $announcement->title => null]">
    <article class="container-x section max-w-3xl" x-data x-init="$store.me.mark([{{ $announcement->id }}])">
        <span class="badge">{{ \App\Models\Announcement::TYPES[$announcement->type] ?? '' }}</span>
        <h1 class="mt-2 text-3xl text-maroon">{{ $announcement->title }}</h1>
        @if($announcement->image)<x-img :path="$announcement->image" :alt="$announcement->title" class="mt-4 w-full rounded-2xl"/>@endif
        <p class="mt-4 whitespace-pre-line">{{ $announcement->body }}</p>
        @if($announcement->url)<a class="btn btn-primary mt-5" href="{{ \Illuminate\Support\Str::startsWith($announcement->url, '/') ? url($announcement->url) : $announcement->url }}">{{ $announcement->button_label ?: 'Open' }}</a>@endif
    </article>
</x-layout>
