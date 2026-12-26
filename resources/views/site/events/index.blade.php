<x-layout title="Festivals and Religious Events" :crumbs="['Events' => null]">
    <div class="container-x section">
        <x-heading title="Festival Calendar and Events" :level="1"/>
        <form class="card mb-6 flex flex-wrap gap-3 p-4">
            <input class="input sm:w-52" type="month" name="month" value="{{ $month }}" aria-label="Month">
            <select class="input sm:w-52" name="type" aria-label="Type"><option value="">Events and festivals</option><option value="festival" @selected(request('type') === 'festival')>Festivals</option><option value="event" @selected(request('type') === 'event')>Events</option></select>
            <button class="btn btn-primary">Show</button>
        </form>
        @if($events->isEmpty())<x-empty>No events scheduled for this period.</x-empty>@endif
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @foreach($events as $e)<x-card :href="route('events.show', $e->slug)" :title="$e->title" :image="$e->image" :badge="$e->starts_at->format('d M Y, h:i A')" :meta="$e->is_online ? 'Online' : $e->location" :text="$e->excerpt"/>@endforeach
        </div>
        <div class="mt-6">{{ $events->links() }}</div>
    </div>
</x-layout>
