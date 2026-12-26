<x-admin.layout :title="$r->title">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="text-2xl text-maroon">{{ $r->title }}</h1>
        <div class="flex gap-2">
            @if($r->exportable)
                @foreach(['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $f => $l)<a class="btn btn-outline btn-sm" href="{{ route('admin.resource.export', [$r->key] + request()->query() + ['format' => $f]) }}">{{ $l }}</a>@endforeach
            @endif
            @if($r->canCreate && auth()->user()->can($r->key.'.manage'))<a class="btn btn-primary btn-sm" href="{{ route('admin.resource.create', $r->key) }}"><x-lucide-plus class="size-4"/> Add {{ $r->singular }}</a>@endif
        </div>
    </div>
    <form class="mb-3 flex flex-wrap gap-2">
        @if($r->search)<input class="input sm:w-64" type="search" name="q" value="{{ request('q') }}" placeholder="Search">@endif
        @foreach($r->filters() as $column => $options)
            <select class="input sm:w-48" name="{{ $column }}" aria-label="{{ $column }}"><option value="">All {{ str_replace(['_id', '_'], ['', ' '], $column) }}</option>@foreach($options as $k => $v)<option value="{{ $k }}" @selected((string) request($column) === (string) $k)>{{ $v }}</option>@endforeach</select>
        @endforeach
        @if($r->exportable)<input class="input sm:w-40" type="date" name="from" value="{{ request('from') }}" aria-label="From"><input class="input sm:w-40" type="date" name="to" value="{{ request('to') }}" aria-label="To">@endif
        <button class="btn btn-outline btn-sm">Filter</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr>@foreach($r->columns as $label)<th>{{ $label }}</th>@endforeach<th></th></tr></thead>
        <tbody>
        @forelse($records as $record)
            <tr>
                @foreach($r->columns as $key => $label)
                    @php($v = data_get($record, $key))
                    <td>
                        @if(in_array($key, ['image', 'photo']))@if($v)<img src="{{ media_url($v) }}" alt="" loading="lazy" class="size-10 rounded object-cover">@endif
                        @elseif($v instanceof \DateTimeInterface){{ $v->format(str_contains($key, 'date') || $key === 'date' ? 'd M Y' : 'd M Y H:i') }}
                        @elseif(is_bool($v) || str_starts_with($key, 'is_') || str_ends_with($key, '_enabled') || in_array($key, ['needs_protocol', 'registration_open']))<span class="badge {{ $v ? '' : 'opacity-40' }}">{{ $v ? 'Yes' : 'No' }}</span>
                        @elseif(in_array($key, ['amount', 'target_amount', 'raised', 'starting_price', 'packages_min_price'])){{ $v === null ? '—' : money($v) }}
                        @else{{ \Illuminate\Support\Str::limit((string) $v, 70) }}@endif
                    </td>
                @endforeach
                <td class="text-right whitespace-nowrap">
                    @if($r->canEdit || $r->key === 'donations')<a class="text-primary font-semibold" href="{{ route('admin.resource.edit', [$r->key, $record->id]) }}">Open</a>@endif
                    @if($r->canDelete && auth()->user()->can($r->key.'.manage'))
                        <form method="post" action="{{ route('admin.resource.destroy', [$r->key, $record->id]) }}" class="ml-2 inline" data-confirm="Delete this {{ strtolower($r->singular) }}?">@csrf @method('delete')<button class="text-red-700">Delete</button></form>
                    @endif
                </td>
            </tr>
        @empty <tr><td colspan="{{ count($r->columns) + 1 }}" class="py-8 text-center text-stone-500">No records yet.</td></tr> @endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $records->links() }}</div>
</x-admin.layout>
