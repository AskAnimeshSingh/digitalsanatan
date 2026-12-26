<x-layout :title="$booking->reference" :noindex="true">
    <div class="container-x section max-w-4xl">
        <a href="{{ route('account') }}" class="text-sm text-primary">← My account</a>
        <h1 class="mt-1 text-2xl text-maroon">{{ $booking->service_title }}</h1>
        <p class="text-sm text-stone-600">{{ $booking->reference }} · <span class="badge">{{ $booking->statusLabel() }}</span></p>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <div class="card p-4 text-sm">
                @foreach(array_filter(['Package' => $booking->package_name.' × '.$booking->quantity, 'Amount' => money($booking->amount), 'Temple' => $booking->temple?->name, 'Date' => $booking->booking_date?->format('d M Y'), 'Time' => $booking->slot?->start_time, 'Devotee' => $booking->name, 'Gotra' => $booking->gotra, 'Family' => $booking->familySummary(), 'Extra offerings' => $booking->addonSummary(), 'GST included' => (float) $booking->tax_amount ? money($booking->tax_amount) : null, 'WhatsApp' => $booking->whatsapp, 'Sankalp' => $booking->sankalp, 'Courier' => trim($booking->courier.' '.$booking->tracking_number)]) as $k => $v)
                    <div class="flex justify-between gap-3 border-b border-stone-100 py-1.5"><span class="text-stone-500">{{ $k }}</span><span class="text-right font-semibold">{{ $v }}</span></div>
                @endforeach
                @foreach($booking->payments as $p)<a class="btn btn-outline btn-sm mt-3 mr-2" href="{{ route('payment.status', $p) }}">{{ $p->status === 'paid' ? 'Payment and receipt' : 'Payment: '.$p->status }}</a>@endforeach
            </div>
            <div class="card p-4"><h2 class="text-lg text-maroon">Tracking</h2>
                <ol class="mt-2 space-y-2 border-l-2 border-gold/50 pl-4 text-sm">@foreach($booking->histories as $h)<li><strong>{{ \App\Models\Booking::STATUSES[$h->status] ?? $h->status }}</strong><span class="block text-xs text-stone-500">{{ $h->created_at->format('d M Y, h:i A') }} {{ $h->note }}</span></li>@endforeach</ol></div>
        </div>
        @if($booking->media->isNotEmpty())
            <h2 class="mt-6 mb-3 text-xl text-maroon">Completion photos and videos</h2>
            <div class="grid gap-3 sm:grid-cols-2">@foreach($booking->media as $m)
                @if($m->type === 'photo')<a href="{{ media_url($m->path) }}" download><x-img :path="$m->path" alt="Seva photo" class="w-full rounded-xl"/></a>
                @else<x-video :url="$m->path"/>@endif
            @endforeach</div>
        @endif
    </div>
</x-layout>
