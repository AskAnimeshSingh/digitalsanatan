<x-admin.layout title="Finance">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><h1 class="text-2xl text-maroon">Finance & Payments</h1><a class="btn btn-outline btn-sm" href="{{ route('admin.reports') }}">Downloadable reports</a></div>
    <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-5">
        @foreach(['donation' => 'Donations', 'puja' => 'Puja', 'chadhava' => 'Chadhava', 'kumbh' => 'Ardh Kumbh', 'event' => 'Other services'] as $k => $label)<div class="card p-3"><p class="text-xs text-stone-500">{{ $label }} (gross)</p><p class="text-lg font-bold text-maroon">{{ money($totals[$k] ?? 0) }}</p></div>@endforeach
    </div>
    <form class="mb-3 flex flex-wrap gap-2">
        <input class="input sm:w-64" name="q" value="{{ request('q') }}" placeholder="Transaction, order or payment ID">
        <select class="input sm:w-40" name="category" aria-label="Category"><option value="">All categories</option>@foreach(['donation', 'puja', 'chadhava', 'kumbh', 'event'] as $c)<option value="{{ $c }}" @selected(request('category') === $c)>{{ ucfirst($c) }}</option>@endforeach</select>
        <select class="input sm:w-40" name="status" aria-label="Status"><option value="">All statuses</option>@foreach(['created' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded', 'partially_refunded' => 'Part refunded'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <input class="input sm:w-40" type="date" name="from" value="{{ request('from') }}" aria-label="From"><input class="input sm:w-40" type="date" name="to" value="{{ request('to') }}" aria-label="To">
        <button class="btn btn-outline btn-sm">Filter</button>
    </form>
    <div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Reference</th><th>Category</th><th>Amount</th><th>Method</th><th>Status</th><th>Razorpay IDs</th><th>Receipt</th></tr></thead><tbody>
        @forelse($payments as $p)<tr><td>{{ $p->created_at->format('d M Y H:i') }}</td><td><a class="font-semibold text-primary" href="{{ route('admin.payments.show', $p) }}">{{ $p->payable?->reference ?? $p->public_id }}</a></td><td class="capitalize">{{ $p->category }}</td><td>{{ money($p->amount) }}</td><td>{{ $p->method }}</td><td><span class="badge">{{ $p->status }}</span>@if($p->mode === 'test') <span class="text-xs">test</span>@endif</td><td class="text-xs">{{ $p->razorpay_order_id }}<br>{{ $p->razorpay_payment_id }}</td><td class="text-xs">{{ $p->receipt?->number }}</td></tr>
        @empty<tr><td colspan="8" class="py-8 text-center text-stone-500">No transactions yet.</td></tr>@endforelse
    </tbody></table></div>
    <div class="mt-4">{{ $payments->links() }}</div>
</x-admin.layout>
