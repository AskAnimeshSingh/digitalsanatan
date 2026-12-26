<x-admin.layout :title="$title">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-2xl text-maroon">{{ $title }}</h1>
        <form class="flex flex-wrap items-end gap-2">
            <label class="text-xs">From<input class="input" type="date" name="from" value="{{ request('from') }}"></label>
            <label class="text-xs">To<input class="input" type="date" name="to" value="{{ request('to') }}"></label>
            <button class="btn btn-primary btn-sm">Apply</button>
            @foreach(['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $f => $l)<button class="btn btn-outline btn-sm" name="format" value="{{ $f }}">{{ $l }}</button>@endforeach
        </form>
    </div>
    <div class="table-wrap"><table class="table"><thead><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
        @forelse($rows as $row)<tr>@foreach((array) $row as $value)<td>{{ $value }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($headings) }}" class="text-center text-stone-500">No records.</td></tr>@endforelse
    </tbody></table></div>
    <div class="mt-4">{{ $rows->links() }}</div>
</x-admin.layout>
