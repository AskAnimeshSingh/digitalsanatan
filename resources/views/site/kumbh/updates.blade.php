<x-layout title="Ardh Kumbh 2027 Live Updates" :crumbs="['Ardh Kumbh 2027' => route('kumbh.index'), 'Updates' => null]">
    <div class="container-x section max-w-4xl">
        <x-heading title="Live Updates and Advisories" :level="1"/>
        <div class="mb-5 flex gap-2 overflow-x-auto"><a class="btn btn-sm shrink-0 {{ $type ? 'btn-outline' : 'btn-primary' }}" href="{{ route('kumbh.updates') }}">All</a>@foreach(\App\Models\KumbhUpdate::TYPES as $k => $v)<a class="btn btn-sm shrink-0 {{ $type === $k ? 'btn-primary' : 'btn-outline' }}" href="{{ route('kumbh.updates', ['type' => $k]) }}">{{ $v }}</a>@endforeach</div>
        @forelse($updates as $u)
            <article class="card mb-3 p-4"><span class="badge">{{ \App\Models\KumbhUpdate::TYPES[$u->type] ?? '' }}</span> <time class="text-xs text-stone-500">{{ $u->published_at->format('d M Y, h:i A') }}</time><h2 class="mt-1 text-lg">{{ $u->title }}</h2><div class="prose-content text-sm">{!! $u->body !!}</div></article>
        @empty <x-empty>No updates yet.</x-empty> @endforelse
        {{ $updates->links() }}
    </div>
</x-layout>
