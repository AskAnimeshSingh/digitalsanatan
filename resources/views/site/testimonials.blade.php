<x-layout title="Testimonials" :crumbs="['Testimonials' => null]">
    <div class="container-x section">
        <x-heading title="Devotee Experiences" :level="1"/>
        @if($items->isEmpty())<x-empty>Devotee experiences will appear here.</x-empty>@endif
        <div class="grid gap-4 md:grid-cols-3">
            @foreach($items as $t)<figure class="card p-5"><p class="text-gold">{{ str_repeat('★', $t->rating) }}</p><blockquote class="mt-2">“{{ $t->message }}”</blockquote><figcaption class="mt-3 font-semibold">{{ $t->name }} <span class="font-normal text-stone-500">{{ $t->city }}</span></figcaption></figure>@endforeach
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    </div>
</x-layout>
