<x-layout title="Tirth Yatra" description="Pilgrimage destinations, itineraries and group booking enquiry." :crumbs="['Tirth Yatra' => null]">
    <div class="container-x section">
        <x-heading title="Tirth Yatra" subtitle="Pilgrimage information and assistance" :level="1"/>
        @if($packages->isEmpty())<x-empty>Yatra packages will be announced soon. You can still send us an enquiry.</x-empty>@endif
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @foreach($packages as $p)<x-card :href="route('yatra.show', $p->slug)" :title="$p->title" :image="$p->image" :meta="trim($p->destination.' · '.$p->duration, ' ·')" :text="$p->excerpt" :price="$p->starting_price" cta="Details"/>@endforeach
        </div>
        <div class="mt-6">{{ $packages->links() }}</div>
        <a class="btn btn-primary mt-6" href="{{ route('enquiry.yatra') }}">Send a yatra enquiry</a>
    </div>
</x-layout>
