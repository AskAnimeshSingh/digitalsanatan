<x-layout title="Announcements" :crumbs="['Announcements' => null]">
    <div class="container-x section max-w-3xl">
        <x-heading title="Announcements" :level="1"/>
        @forelse($items as $a)
            <a href="{{ route('announcements.show', $a->id) }}" class="card mb-3 block p-4"><span class="badge">{{ \App\Models\Announcement::TYPES[$a->type] ?? '' }}</span> <span class="text-xs text-stone-500">{{ $a->created_at->format('d M Y') }}</span><h2 class="mt-1 text-lg">{{ $a->title }}</h2></a>
        @empty <x-empty>No announcements.</x-empty> @endforelse
        {{ $items->links() }}
    </div>
</x-layout>
