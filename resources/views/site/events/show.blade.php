<x-layout :title="$event->title" :description="$event->excerpt" :model="$event" :image="media_url($event->image)" :crumbs="['Events' => route('events.index'), $event->title => null]"
    :schema="[['@type' => 'Event', 'name' => $event->title, 'startDate' => $event->starts_at->toAtomString(), 'endDate' => $event->ends_at?->toAtomString(), 'description' => $event->excerpt, 'eventAttendanceMode' => $event->is_online ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/OfflineEventAttendanceMode', 'location' => $event->is_online ? ['@type' => 'VirtualLocation', 'url' => $event->stream_url ?: url()->current()] : ['@type' => 'Place', 'name' => $event->location ?: $event->temple?->name, 'address' => $event->location], 'organizer' => ['@id' => url('/').'#org']]]">
    <div class="container-x section grid gap-8 lg:grid-cols-[3fr_2fr]">
        <div class="min-w-0">
            <x-img :path="$event->image" :alt="$event->title" :eager="true" class="aspect-video w-full rounded-2xl"/>
            <h1 class="mt-5 text-3xl text-maroon">{{ $event->title }}</h1>
            <p class="mt-2"><x-lucide-calendar class="inline size-4"/> {{ $event->starts_at->format('d M Y, h:i A') }} @if($event->ends_at)– {{ $event->ends_at->format('d M Y, h:i A') }}@endif</p>
            <p><x-lucide-map-pin class="inline size-4"/> {{ $event->is_online ? 'Online' : ($event->location ?: $event->temple?->name) }}</p>
            <div class="prose-content mt-4">{!! $event->description !!}</div>
            @if($event->stream_url)<div class="mt-4"><h2 class="mb-2 text-xl text-maroon">Live stream</h2><x-video :url="$event->stream_url" :title="$event->title"/></div>@endif
        </div>
        @if($event->registration_open && $event->starts_at->isFuture())
            <form method="post" action="{{ route('events.register', $event) }}" class="card h-fit space-y-3 p-5">@csrf
                <h2 class="text-xl text-maroon">Register</h2>
                <p class="text-sm">{{ $event->fee > 0 ? money($event->fee).' per person' : 'Free registration' }}</p>
                <x-field name="name" label="Full name" :required="true" :value="auth()->user()?->name"/>
                <x-field name="mobile" label="Mobile" type="tel" :required="true" :value="auth()->user()?->mobile"/>
                <x-field name="email" label="Email" type="email" :value="auth()->user()?->email"/>
                <x-field name="persons" label="Persons" type="number" :value="1" :required="true" min="1" max="10"/>
                <button class="btn btn-primary w-full" data-once>{{ $event->fee > 0 ? 'Register and pay' : 'Register' }}</button>
            </form>
        @endif
    </div>
</x-layout>
