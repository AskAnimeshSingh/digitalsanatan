@php($label = \App\Models\Article::CATEGORIES[$category] ?? 'Sacred Library')
<x-layout :title="$label" description="Aarti, Chalisa, Mantra, Stotra, Vrat Katha and dharma articles in Hindi and English." :crumbs="['Sacred Library' => $category ? route('library.index') : null] + ($category ? [$label => null] : [])">
    <div class="container-x section">
        <x-heading :title="$label" :level="1"/>
        <form class="mb-4 flex gap-2"><input type="hidden" name="category" value="{{ $category }}"><input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Search the library"><button class="btn btn-primary">Search</button></form>
        <div class="mb-6 flex gap-2 overflow-x-auto pb-1">
            <a href="{{ route('library.index') }}" class="btn btn-sm shrink-0 {{ $category ? 'btn-outline' : 'btn-primary' }}">All</a>
            @foreach(\App\Models\Article::CATEGORIES as $k => $v)<a href="{{ route('library.index', ['category' => $k]) }}" class="btn btn-sm shrink-0 {{ $category === $k ? 'btn-primary' : 'btn-outline' }}">{{ $v }}</a>@endforeach
        </div>
        @if($articles->isEmpty())<x-empty>Content for this section is being prepared.</x-empty>@endif
        <div class="grid gap-4 grid-cols-1 min-[420px]:grid-cols-2 lg:grid-cols-3">
            @foreach($articles as $a)<x-card :href="route('library.show', $a->slug)" :title="$a->title" :image="$a->image" :meta="$a->title_hi" :text="$a->excerpt" :badge="\App\Models\Article::CATEGORIES[$a->category] ?? null"/>@endforeach
        </div>
        <div class="mt-6">{{ $articles->links() }}</div>
    </div>
</x-layout>
