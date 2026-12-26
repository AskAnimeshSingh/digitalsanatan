<x-layout title="Daily Darshan" description="Daily darshan images, aarti and devotional messages." :crumbs="['Daily Darshan' => null]">
    <div class="container-x section">
        <x-heading title="Daily Darshan" :level="1"/>
        <a href="{{ route('darshan.live') }}" class="btn btn-primary mb-5"><x-lucide-radio class="size-4"/> Watch Live Darshan</a>
        @if($items->isEmpty())<x-empty>Today's darshan will appear here.</x-empty>@endif
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @foreach($items as $d)<x-card :href="route('darshan.show', $d->id)" :title="$d->title" :image="$d->image" :meta="$d->date->format('l, d M Y')" :badge="$d->date->isToday() ? 'Today' : $d->deity?->name"/>@endforeach
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    </div>
</x-layout>
