<x-layout title="Search" :noindex="true" :crumbs="['Search' => null]">
    <div class="container-x section">
        <form class="mb-8 flex gap-2"><input class="input" type="search" name="q" value="{{ $term }}" placeholder="Search temples, puja, chadhava, mantra..." autofocus><button class="btn btn-primary">Search</button></form>
        @forelse($results as $group => $rows)
            <h2 class="mt-6 mb-2 text-xl text-maroon">{{ $group }}</h2>
            <div class="grid gap-2 sm:grid-cols-2">@foreach($rows as [$name, $meta, $url])<a class="card p-3" href="{{ $url }}"><strong>{{ $name }}</strong><span class="block text-xs text-stone-500">{{ $meta }}</span></a>@endforeach</div>
        @empty
            <x-empty>{{ $term ? 'No results for "'.$term.'".' : 'Type at least two letters to search.' }}</x-empty>
        @endforelse
    </div>
</x-layout>
