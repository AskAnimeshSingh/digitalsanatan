@php($fee = \App\Http\Controllers\EnquiryController::protocolFee())
<x-layout title="Register for Ardh Kumbh 2028" description="Register your Prayagraj visit and ask for travel, stay or protocol assistance." :crumbs="['Ardh Kumbh 2028' => route('kumbh.index'), 'Registration' => null]">
    <div class="container-x section max-w-3xl">
        <x-heading title="Ardh Kumbh 2028 Registration" subtitle="Register your visit to receive updates and assistance. This is not a government permit or pass." :level="1"/>
        <form method="post" action="{{ route('kumbh.register') }}" class="card grid gap-4 p-5 sm:grid-cols-2 sm:p-8">@csrf
            <div class="contents" x-data="{ protocol: {{ old('needs_protocol', request('type') === 'protocol') ? 'true' : 'false' }}, visitors: {{ (int) old('visitors', 1) }} }" @input="if ($event.target.name === 'visitors') visitors = Math.max(0, parseInt($event.target.value) || 0)">
            <x-field name="name" label="Full name" :required="true" :value="auth()->user()?->name"/>
            <x-field name="mobile" label="Mobile number" type="tel" :required="true" :value="auth()->user()?->mobile" inputmode="numeric"/>
            <x-field name="email" label="Email" type="email" :value="auth()->user()?->email"/>
            <x-field name="visitors" label="Number of visitors" type="number" :value="1" min="1" max="500" :required="true"/>
            <x-field name="city" label="City" :required="true"/>
            <x-field name="state" label="State" :required="true"/>
            <x-field name="country" label="Country" value="India" :required="true"/>
            <x-field name="visit_date" label="Preferred visit date" type="date"/>
            <div class="grid gap-2 sm:col-span-2">
                @foreach(['needs_accommodation' => 'I need accommodation information', 'needs_travel' => 'I need travel assistance', 'needs_protocol' => 'I need protocol assistance (guidance and coordination)'] as $name => $label)
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="{{ $name }}" value="1" class="accent-orange-600" @checked(old($name, request('type') === 'protocol' && $name === 'needs_protocol')) @if($name === 'needs_protocol') @change="protocol = $event.target.checked" @endif> {{ $label }}</label>
                @endforeach
            </div>
            <x-field name="special_assistance" label="Special assistance (elderly, wheelchair, medical)" class="sm:col-span-2"/>
            <x-field name="notes" label="Additional information" type="textarea" class="sm:col-span-2"/>
            @if($fee)
                <div x-cloak x-show="protocol" class="rounded-xl border border-gold/40 bg-cream p-4 sm:col-span-2" aria-live="polite">
                    <div class="flex justify-between gap-3 text-sm"><span>Protocol assistance, per person</span><strong>{{ money($fee) }}</strong></div>
                    <div class="mt-1 flex justify-between gap-3 text-lg text-maroon"><span>Total for <span x-text="visitors"></span></span><strong x-text="'₹' + (visitors * {{ $fee }}).toLocaleString('en-IN')"></strong></div>
                </div>
            @endif
            <button class="btn btn-primary sm:col-span-2" data-once @if($fee) x-text="protocol ? 'Continue' : 'Register'" @endif>Register</button>
            </div>
        </form>
    </div>
</x-layout>
