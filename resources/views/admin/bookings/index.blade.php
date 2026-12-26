<x-admin.layout title="Bookings">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><h1 class="text-2xl text-maroon">Bookings & Orders</h1>
        <div class="flex gap-2">@foreach(['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'] as $f => $l)<a class="btn btn-outline btn-sm" href="{{ route('admin.bookings.export', request()->query() + ['format' => $f]) }}">{{ $l }}</a>@endforeach</div></div>
    <form class="mb-3 flex flex-wrap gap-2">
        <input class="input sm:w-64" name="q" value="{{ request('q') }}" placeholder="Reference, name, mobile">
        <select class="input sm:w-40" name="type" aria-label="Type"><option value="">All types</option>@foreach($types as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach</select>
        <select class="input sm:w-48" name="status" aria-label="Status"><option value="">All statuses</option>@foreach(\App\Models\Booking::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <input class="input sm:w-44" type="date" name="date" value="{{ request('date') }}" aria-label="Booking date">
        <button class="btn btn-outline btn-sm">Filter</button>
    </form>
    <div class="table-wrap"><table class="table"><thead><tr><th>Reference</th><th>Service</th><th>Devotee</th><th>Date</th><th>Amount</th><th>Status</th><th>Created</th></tr></thead><tbody>
        @forelse($bookings as $b)<tr><td><a class="font-semibold text-primary" href="{{ route('admin.bookings.show', $b) }}">{{ $b->reference }}</a></td><td>{{ $b->service_title }}<span class="block text-xs text-stone-500">{{ $b->package_name }}</span></td><td>{{ $b->name }}<span class="block text-xs text-stone-500">{{ $b->mobile }}</span></td><td>{{ $b->booking_date?->format('d M Y') }}</td><td>{{ money($b->amount) }}</td><td><span class="badge">{{ $b->statusLabel() }}</span></td><td>{{ $b->created_at->format('d M H:i') }}</td></tr>
        @empty<tr><td colspan="7" class="py-8 text-center text-stone-500">No bookings yet.</td></tr>@endforelse
    </tbody></table></div>
    <div class="mt-4">{{ $bookings->links() }}</div>
</x-admin.layout>
