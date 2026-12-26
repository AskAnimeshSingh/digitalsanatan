<x-layout title="Secure Payment" :noindex="true">
    <div class="container-x section max-w-lg">
        <div class="card p-6 text-center">
            <x-lucide-shield-check class="mx-auto size-10 text-primary"/>
            <h1 class="mt-2 text-2xl text-maroon">Complete your payment</h1>
            <p class="mt-1 text-sm text-stone-600">Reference {{ $payable->reference }}</p>
            <p class="my-4 text-4xl font-bold">{{ money($payment->amount) }}</p>
            @if($ready)
                <form id="verify" method="post" action="{{ route('payment.verify', $payment) }}">@csrf
                    <input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_signature">
                </form>
                <button id="pay" class="btn btn-primary w-full" disabled>Loading secure checkout…</button>
                <p id="pay-error" class="mt-3 hidden text-sm text-red-700" role="alert"></p>
                @if($payment->mode === 'test')<p class="mt-3 badge">Test mode: no real money is charged</p>@endif
                <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
                <script>
                (function () {
                    var button = document.getElementById('pay'), error = document.getElementById('pay-error');
                    function show(message) { error.textContent = message; error.classList.remove('hidden'); }
                    if (!window.Razorpay) { show(@js(__('The payment window could not load. Check your connection and refresh.'))); return; }
                    var options = @json([
                        'key' => $keyId, 'order_id' => $payment->razorpay_order_id, 'amount' => \App\Services\PaymentService::paise($payment->amount), 'currency' => $payment->currency,
                        'name' => site_name(), 'description' => $payable->reference, 'image' => brand_logo(),
                        'prefill' => ['name' => $payable->name, 'email' => $payable->email, 'contact' => $payable->mobile],
                        'theme' => ['color' => setting('theme.primary', '#e8620c')],
                    ]);
                    options.handler = function (response) {
                        var form = document.getElementById('verify');
                        ['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature'].forEach(function (k) { form.elements[k].value = response[k]; });
                        button.disabled = true; button.textContent = @js(__('Verifying payment…'));
                        form.submit();
                    };
                    var checkout = new Razorpay(options);
                    checkout.on('payment.failed', function (r) { show(r.error.description || @js(__('Payment failed. You can try again.'))); });
                    button.disabled = false; button.textContent = @js(__('Pay now'));
                    button.addEventListener('click', function () { error.classList.add('hidden'); checkout.open(); });
                    checkout.open();
                })();
                </script>
            @else
                <p class="rounded-xl bg-amber-50 p-4 text-sm">Online payment is not available right now. Your reference is saved; please <a class="underline" href="{{ route('enquiry.contact') }}">contact us</a> or try again later.</p>
                <a class="btn btn-outline mt-4" href="{{ route('payment.checkout', $payment) }}">Try again</a>
            @endif
        </div>
    </div>
</x-layout>
