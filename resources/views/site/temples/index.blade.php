<x-layout title="Temple Directory" description="Search temples by state, city and deity. Timings, history, puja and chadhava." :crumbs="['Temples' => null]">
    <div class="container-x section">
        <x-heading title="Temple Directory" :level="1"/>
        <form class="card mb-6 grid gap-3 p-4 sm:grid-cols-3 lg:grid-cols-6">
            <input class="input lg:col-span-2" type="search" name="q" value="{{ request('q') }}" placeholder="Temple or city">
            @foreach(['state' => ['All states', $states->combine($states)], 'city' => ['All cities', $cities->combine($cities)], 'deity' => ['All deities', $deities], 'category' => ['All categories', $categories]] as $name => [$all, $options])
                <select class="input" name="{{ $name }}" aria-label="{{ $all }}"><option value="">{{ $all }}</option>@foreach($options as $k => $v)<option value="{{ $k }}" @selected(request($name) === (string) $k)>{{ $v }}</option>@endforeach</select>
            @endforeach
            <button class="btn btn-primary lg:col-span-6">Search</button>
        </form>
        @if($temples->isEmpty())<x-empty>No temples match your search.</x-empty>@endif
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @foreach($temples as $t)<x-card :href="route('temples.show', $t->slug)" :title="$t->name" :image="$t->image" :meta="$t->city.', '.$t->state" :badge="$t->deity?->name" :text="$t->excerpt" cta="View temple"/>@endforeach
        </div>
        <div class="mt-6">{{ $temples->links() }}</div>
    </div>
</x-layout>
