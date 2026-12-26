<x-admin.layout :title="$booking->reference">
    <a class="text-sm text-primary" href="{{ route('admin.bookings.index') }}">← Bookings</a>
    <h1 class="mb-4 text-2xl text-maroon">{{ $booking->reference }} <span class="badge">{{ $booking->statusLabel() }}</span></h1>
    <div class="grid gap-4 xl:grid-cols-2">
        <div class="space-y-4">
            <dl class="card p-4 text-sm">
                @foreach(array_filter(['Service' => $booking->service_title, 'Package' => $booking->package_name.' × '.$booking->quantity, 'Amount' => money($booking->amount), 'Temple' => $booking->temple?->name, 'Date' => $booking->booking_date?->format('d M Y'), 'Slot' => $booking->slot?->start_time, 'Name' => $booking->name, 'Mobile' => $booking->mobile, 'Email' => $booking->email, 'Gotra' => $booking->gotra, 'Rashi' => $booking->rashi, 'Nakshatra' => $booking->nakshatra, 'Date of birth' => $booking->dob?->format('d M Y'), 'Family' => $booking->familySummary(), 'Extra offerings' => $booking->addonSummary(), 'GST included' => (float) $booking->tax_amount ? money($booking->tax_amount) : null, 'WhatsApp' => $booking->whatsapp, 'Sankalp' => $booking->sankalp, 'Instructions' => $booking->instructions, 'Address' => $booking->address]) as $k => $v)
                    <div class="flex justify-between gap-3 border-b border-stone-100 py-1.5"><dt class="text-stone-500">{{ $k }}</dt><dd class="min-w-0 text-right font-semibold break-words">{{ $v }}</dd></div>
                @endforeach
                @can('payments.view')@foreach($booking->payments as $p)<a class="btn btn-outline btn-sm mt-3 mr-2" href="{{ route('admin.payments.show', $p) }}">Transaction: {{ $p->status }}</a>@endforeach @endcan
            </dl>
            <div class="card p-4 text-sm"><h2 class="mb-2 font-semibold">Status history</h2>
                @foreach($booking->histories as $h)<div class="border-b border-stone-100 py-1.5"><strong>{{ \App\Models\Booking::STATUSES[$h->status] ?? $h->status }}</strong> <span class="text-xs text-stone-500">{{ $h->created_at->format('d M Y H:i') }} · {{ $h->user?->name ?? 'system' }}</span><p>{{ $h->note }}</p></div>@endforeach</div>
        </div>
        @can('bookings.manage')
        <form method="post" action="{{ route('admin.bookings.update', $booking) }}" enctype="multipart/form-data" class="card h-fit space-y-3 p-4">@csrf @method('put')
            <h2 class="font-semibold">Update booking</h2>
            <x-field name="status" label="Status" :options="\App\Models\Booking::STATUSES" :value="$booking->status"/>
            <x-field name="note" label="Note (visible to devotee)"/>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify" value="1" checked> Send update to devotee</label>
            <x-field name="priest_id" label="Assigned priest" :options="['' => '—'] + $priests->all()" :value="$booking->priest_id"/>
            <div class="grid gap-3 sm:grid-cols-2"><x-field name="courier" label="Prasad courier" :value="$booking->courier"/><x-field name="tracking_number" label="Tracking number" :value="$booking->tracking_number"/></div>
            <div><label class="label">Completion photos</label><input class="input" type="file" name="photos[]" multiple accept="image/*"></div>
            <div><label class="label">Completion video (MP4/WebM)</label><input class="input" type="file" name="video" accept="video/mp4,video/webm"></div>
            <x-field name="video_url" label="or video link (YouTube)" type="url"/>
            <x-field name="admin_notes" label="Internal notes" type="textarea" :value="$booking->admin_notes"/>
            @if($booking->media->isNotEmpty())<p class="text-sm">{{ $booking->media->count() }} file(s) already uploaded.</p>@endif
            <button class="btn btn-primary">Save changes</button>
        </form>
        @endcan
    </div>
</x-admin.layout>
