<x-admin.layout title="Dashboard">
    <h1 class="mb-4 text-2xl text-maroon">Dashboard</h1>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <div class="card border-l-4 border-l-green-600 p-3"><p class="text-xs text-stone-500">Active visitors (5 min)</p><p class="text-xl font-bold">{{ $active }}</p></div>
        @foreach($cards as $label => $value)<div class="card p-3"><p class="text-xs text-stone-500">{{ $label }}</p><p class="text-xl font-bold text-maroon">{{ $value }}</p></div>@endforeach
    </div>
    <div class="mt-4 grid gap-4 lg:grid-cols-2">@foreach($charts as $title => $data)<x-admin.chart :title="$title" :data="$data"/>@endforeach</div>
    @if($recent->isNotEmpty())
        <h2 class="mt-6 mb-2 text-lg text-maroon">Recent bookings</h2>
        <div class="table-wrap"><table class="table"><thead><tr><th>Reference</th><th>Service</th><th>Name</th><th>Amount</th><th>Status</th></tr></thead><tbody>
            @foreach($recent as $b)<tr><td><a class="text-primary" href="{{ route('admin.bookings.show', $b) }}">{{ $b->reference }}</a></td><td>{{ $b->service_title }}</td><td>{{ $b->name }}</td><td>{{ money($b->amount) }}</td><td>{{ $b->statusLabel() }}</td></tr>@endforeach
        </tbody></table></div>
    @endif
</x-admin.layout>
