<x-layout title="Track your Ardh Kumbh request" :noindex="true" :crumbs="['Ardh Kumbh 2027' => route('kumbh.index'), 'Track request' => null]">
    <div class="container-x section max-w-xl">
        <x-heading title="Track your request" subtitle="Enter your Registration ID and the mobile number you registered with." :level="1"/>
        <form method="post" action="{{ route('kumbh.track') }}" class="card grid gap-4 p-5">@csrf
            <x-field name="reference" label="Registration ID" :required="true"/>
            <x-field name="mobile" label="Mobile number" type="tel" inputmode="numeric" :required="true"/>
            <button class="btn btn-primary">Check status</button>
        </form>
        @if($registration)
            <dl class="card mt-5 divide-y divide-stone-100 p-5 text-sm" aria-live="polite">
                @foreach(array_filter([
                    'Registration ID' => $registration->reference,
                    'Status' => \App\Admin\Resources\KumbhRegistrations::STATUSES[$registration->status] ?? $registration->status,
                    'Visitors' => $registration->visitors,
                    'Visit date' => $registration->visit_date?->format('d M Y') ?? 'Not decided',
                    'Protocol assistance' => $registration->needs_protocol ? 'Requested' : 'Not requested',
                    'Charge' => $registration->payment_state,
                    'Coordinator' => $registration->coordinator_name ?: 'Will be assigned',
                ]) as $label => $value)
                    <div class="flex justify-between gap-3 py-2"><dt class="text-stone-500">{{ $label }}</dt><dd class="text-right font-semibold">{{ $value }}</dd></div>
                @endforeach
                @if($registration->coordinator_phone)<div class="flex justify-between gap-3 py-2"><dt class="text-stone-500">Coordinator phone</dt><dd><a class="font-semibold text-primary" href="tel:{{ $registration->coordinator_phone }}">{{ $registration->coordinator_phone }}</a></dd></div>@endif
            </dl>
        @endif
    </div>
</x-layout>
