@php($label = ['puja' => 'Online Puja Booking', 'chadhava' => 'Chadhava and Sacred Offerings'][$type])
<x-layout :title="$label" :crumbs="[$label => null]">
    <div class="container-x section">
        <x-heading :title="$label" :subtitle="$type === 'puja' ? 'Choose a puja, give your sankalp and receive confirmation online.' : 'Offer Jal Abhishek, Bel Patra, Bhog and more at sacred temples.'" :level="1"/>
        <form class="card mb-6 grid gap-3 p-4 sm:grid-cols-4">
            <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search">
            <select class="input" name="category" aria-label="Category"><option value="">All categories</option>@foreach($categories as $k => $v)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $v }}</option>@endforeach</select>
            <select class="input" name="temple" aria-label="Temple"><option value="">All temples</option>@foreach($temples as $k => $v)<option value="{{ $k }}" @selected(request('temple') === $k)>{{ $v }}</option>@endforeach</select>
            <button class="btn btn-primary">Filter</button>
        </form>
        @if($services->isEmpty())<x-empty>Nothing is available here yet. Please check again soon.</x-empty>@endif
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @foreach($services as $s)<x-card :href="$s->url()" :title="$s->title" :image="$s->image" :meta="$s->temple ? $s->temple->name.', '.$s->temple->city : null" :text="$s->excerpt" :price="$s->min_price" cta="Book now"/>@endforeach
        </div>
        <div class="mt-6">{{ $services->links() }}</div>
    </div>
</x-layout>
