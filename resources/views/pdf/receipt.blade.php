@php($d = $receipt->data)
@php($logo = setting('brand.logo') ? public_path('uploads/'.setting('brand.logo')) : public_path('images/brand/logo.png'))
<style>
    body { font-family: freeserif; font-size: 10.5pt; color: #28231f; }
    .head { border-bottom: 3px solid #e8620c; padding-bottom: 8px; }
    h1 { color: #7a1418; font-size: 17pt; margin: 0; }
    table.d { width: 100%; border-collapse: collapse; margin-top: 12px; }
    table.d td { border: 1px solid #ddd; padding: 6px 9px; }
    td.k { width: 34%; background: #f7f0e5; font-weight: bold; }
    .amount { font-size: 15pt; font-weight: bold; color: #7a1418; }
    .cancel { color: #b00020; font-size: 14pt; font-weight: bold; border: 2px solid #b00020; padding: 6px; text-align: center; }
    .small { font-size: 8.5pt; color: #666; }
</style>
<table class="head" width="100%"><tr>
    <td width="90"><img src="{{ $logo }}" width="80"></td>
    <td><h1>{{ setting('site.name_hi') }}<br>{{ site_name() }}</h1>
        <div class="small">{{ setting('contact.address') }}<br>{{ setting('contact.phone') }} {{ setting('contact.email') }}<br>{{ setting('receipt.registration') }}</div></td>
</tr></table>
<h2 style="text-align:center">{{ $d['is_donation'] ? 'Donation Acknowledgement' : 'Payment Receipt' }}</h2>
@if($receipt->status === 'cancelled')<div class="cancel">CANCELLED: {{ $receipt->cancel_reason }}</div>@endif
<table class="d">
    <tr><td class="k">Receipt number</td><td>{{ $receipt->number }}</td></tr>
    <tr><td class="k">Date</td><td>{{ ($payment->paid_at ?? $receipt->created_at)->format('d M Y, h:i A') }}</td></tr>
    <tr><td class="k">{{ $d['is_donation'] ? 'Donor' : 'Devotee' }}</td><td>{{ $d['name'] }}</td></tr>
    <tr><td class="k">Mobile</td><td>{{ $d['mobile'] }}</td></tr>
    @if($d['email'])<tr><td class="k">Email</td><td>{{ $d['email'] }}</td></tr>@endif
    @if($d['address'])<tr><td class="k">Address</td><td>{{ $d['address'] }}</td></tr>@endif
    @if($d['pan'])<tr><td class="k">PAN</td><td>{{ $d['pan'] }}</td></tr>@endif
    <tr><td class="k">Category</td><td>{{ $d['category'] }}</td></tr>
    @if($d['addons'] ?? null)<tr><td class="k">Extra offerings</td><td>{{ $d['addons'] }}</td></tr>@endif
    @if($d['tax_amount'] ?? 0)<tr><td class="k">GSTIN</td><td>{{ $d['gstin'] }}</td></tr><tr><td class="k">Value before GST</td><td>{{ money($payment->amount - $d['tax_amount']) }}</td></tr><tr><td class="k">GST ({{ $d['tax_rate'] }}%)</td><td>{{ money($d['tax_amount']) }}</td></tr>@endif
    <tr><td class="k">Reference</td><td>{{ $d['reference'] }}</td></tr>
    <tr><td class="k">Transaction ID</td><td>{{ $payment->public_id }}</td></tr>
    <tr><td class="k">Razorpay payment ID</td><td>{{ $payment->razorpay_payment_id }}</td></tr>
    <tr><td class="k">Payment method</td><td>{{ strtoupper((string) $payment->method) }}</td></tr>
    <tr><td class="k">Payment status</td><td>{{ ucfirst(str_replace('_', ' ', $payment->status)) }}{{ $payment->mode === 'test' ? ' (TEST MODE: not a real payment)' : '' }}</td></tr>
    <tr><td class="k">Amount</td><td class="amount">{{ money($payment->amount) }}</td></tr>
</table>
@if($d['is_donation'])
    @if(setting('tax.80g_enabled') === '1' && setting('tax.80g_text'))<p>{{ setting('tax.80g_text') }}</p>
    @else<p class="small">This acknowledgement is not a tax exemption certificate.</p>@endif
@endif
<p class="small" style="text-align:center;margin-top:30px">{{ setting('receipt.footer') }}<br>॥ {{ setting('site.tagline') }} ॥</p>
