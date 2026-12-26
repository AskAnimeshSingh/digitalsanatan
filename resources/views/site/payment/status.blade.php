@php
    $view = match ($payment->status) {
        'paid' => ['circle-check', 'text-green-600', 'Payment successful', 'Thank you. Your payment is verified and confirmed.'],
        'failed' => ['circle-x', 'text-red-600', 'Payment failed', 'No booking or donation was confirmed. If money was deducted, your bank will reverse it.'],
        'refunded', 'partially_refunded' => ['undo-2', 'text-amber-600', $payment->status === 'refunded' ? 'Refunded' : 'Partially refunded', 'A refund has been processed to your original payment method.'],
        default => ['clock', 'text-amber-600', 'Payment pending', 'We have not received confirmation yet. This page can be refreshed in a minute. Please do not pay twice.'],
    };
@endphp
<x-layout :title="$view[2]" :noindex="true">
    <div class="container-x section max-w-lg">
        <div class="card p-6 text-center" @if($payment->status === 'paid') data-ring @endif>
            <x-dynamic-component :component="'lucide-'.$view[0]" class="mx-auto size-14 {{ $view[1] }}"/>
            <h1 class="mt-2 text-2xl text-maroon">{{ $view[2] }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $view[3] }}</p>
            <dl class="my-5 divide-y text-left text-sm">
                @foreach(array_filter(['Reference' => $payable->reference, 'Amount' => money($payment->amount), 'Payment ID' => $payment->razorpay_payment_id, 'Receipt' => $payment->receipt?->number, 'Date' => $payment->paid_at?->format('d M Y, h:i A')]) as $label => $value)
                    <div class="flex justify-between gap-3 py-2"><dt class="text-stone-500">{{ $label }}</dt><dd class="text-right font-semibold break-all">{{ $value }}</dd></div>
                @endforeach
            </dl>
            @foreach($payment->refunds as $refund)<p class="text-sm">Refund {{ money($refund->amount) }}: <strong>{{ $refund->status }}</strong></p>@endforeach
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                @if($payment->receipt)<a class="btn btn-primary" href="{{ route('payment.receipt', $payment) }}"><x-lucide-download class="size-4"/> Download receipt</a>
                    <a class="btn btn-outline" target="_blank" rel="noopener" href="https://wa.me/?text={{ urlencode('I received receipt '.$payment->receipt->number.' from '.site_name().' for '.money($payment->amount).'. Jai Shri Ram!') }}">Share on WhatsApp</a>@endif
                @if(in_array($payment->status, ['failed', 'created']))<a class="btn btn-primary" href="{{ route('payment.checkout', $payment) }}">{{ $payment->status === 'failed' ? 'Try again' : 'Return to payment' }}</a>
                    <a class="btn btn-outline" href="{{ route('payment.status', $payment) }}">Refresh status</a>@endif
                <a class="btn btn-outline" href="{{ route('home') }}">Home</a>
            </div>
            @guest<p class="mt-4 text-xs text-stone-500">Log in with OTP on the same mobile number or email to see this in your account.</p>@endguest
        </div>
    </div>
</x-layout>
