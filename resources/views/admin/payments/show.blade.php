<x-admin.layout title="Transaction">
    <a class="text-sm text-primary" href="{{ route('admin.payments.index') }}">← Transactions</a>
    <h1 class="mb-4 text-2xl text-maroon">{{ money($payment->amount) }} <span class="badge">{{ $payment->status }}</span></h1>
    <div class="grid gap-4 lg:grid-cols-2">
        <dl class="card p-4 text-sm">
            @foreach(array_filter(['Transaction' => $payment->public_id, 'Booking / donation reference' => $payment->payable?->reference, 'Payer' => $payment->payable?->name, 'Category' => ucfirst($payment->category), 'Mode' => $payment->mode, 'Method' => $payment->method, 'Order ID' => $payment->razorpay_order_id, 'Payment ID' => $payment->razorpay_payment_id, 'Gateway fee' => $payment->fee !== null ? money($payment->fee) : null, 'Gateway tax' => $payment->tax !== null ? money($payment->tax) : null, 'Paid at' => $payment->paid_at?->format('d M Y H:i'), 'Settlement ID' => $payment->settlement_id, 'Error' => $payment->error]) as $k => $v)
                <div class="flex justify-between gap-3 border-b border-stone-100 py-1.5"><dt class="text-stone-500">{{ $k }}</dt><dd class="min-w-0 text-right font-semibold break-all">{{ $v }}</dd></div>
            @endforeach
            @if($payment->payable instanceof \App\Models\Booking)<a class="btn btn-outline btn-sm mt-3" href="{{ route('admin.bookings.show', $payment->payable) }}">Open booking</a>@endif
        </dl>
        <div class="space-y-4">
            @can('payments.manage')
                @if(in_array($payment->status, ['created', 'failed']))
                    <form method="post" action="{{ route('admin.payments.sync', $payment) }}" class="card p-4">@csrf<p class="mb-2 text-sm">Ask Razorpay for the current status of this order.</p><button class="btn btn-primary btn-sm">Check with Razorpay</button></form>
                @endif
                @if(in_array($payment->status, ['paid', 'partially_refunded']))
                    <form method="post" action="{{ route('admin.payments.refund', $payment) }}" class="card space-y-2 p-4" data-confirm="Send this refund to Razorpay? It cannot be undone.">@csrf
                        <h2 class="font-semibold">Refund</h2>
                        <x-field name="amount" label="Amount (₹)" type="number" step="0.01" :required="true"/>
                        <x-field name="reason" label="Reason" :required="true"/>
                        <x-field name="password" label="Confirm with your password" type="password" :required="true"/>
                        <button class="btn btn-danger btn-sm">Initiate refund</button>
                    </form>
                    <form method="post" action="{{ route('admin.payments.reconcile', $payment) }}" class="card space-y-2 p-4">@csrf<x-field name="settlement_id" label="Settlement ID (reconciliation)" :value="$payment->settlement_id" :required="true"/><button class="btn btn-outline btn-sm">Mark reconciled</button></form>
                @endif
            @endcan
            @if($payment->receipt)
                <div class="card space-y-2 p-4 text-sm"><h2 class="font-semibold">Receipt {{ $payment->receipt->number }} <span class="badge">{{ $payment->receipt->status }}</span></h2>
                    <a class="btn btn-outline btn-sm" href="{{ route('payment.receipt', $payment) }}">Download PDF</a>
                    @can('payments.manage')
                        <form method="post" action="{{ route('admin.receipts.update', $payment->receipt) }}" class="space-y-2">@csrf
                            <select class="input" name="action" aria-label="Action"><option value="email">Email it again</option><option value="correct">Reissue with corrected details</option><option value="cancel">Cancel receipt</option></select>
                            <input class="input" name="reason" placeholder="Reason (required to correct or cancel)"><button class="btn btn-outline btn-sm">Apply</button></form>
                    @endcan
                </div>
            @endif
            @if($payment->refunds->isNotEmpty())<div class="card p-4 text-sm"><h2 class="font-semibold">Refunds</h2>@foreach($payment->refunds as $r)<p>{{ money($r->amount) }} · {{ $r->status }} · {{ $r->reason }} <span class="text-xs text-stone-500">{{ $r->razorpay_refund_id }}</span></p>@endforeach</div>@endif
        </div>
    </div>
</x-admin.layout>
