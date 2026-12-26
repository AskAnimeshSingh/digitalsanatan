@php
    $title = $campaign?->title ?? 'General Donation';
    $amounts = $campaign?->suggested_amounts ?: [101, 251, 501, 1100];
    $min = max(1, (float) ($campaign?->min_amount ?? 1));
@endphp
<x-layout :title="$title" :description="$campaign?->excerpt" :model="$campaign" :image="media_url($campaign?->image)" :crumbs="['Donate' => route('donate.index'), $title => null]">
    <div class="container-x section grid gap-8 lg:grid-cols-[3fr_2fr]">
        <div class="min-w-0">
            @if($campaign)<x-img :path="$campaign->image" :alt="$title" :eager="true" class="aspect-video w-full rounded-2xl"/>@endif
            <h1 class="mt-5 text-3xl text-maroon">{{ $title }}</h1>
            @if($campaign)
                <p class="mt-2">{{ $campaign->excerpt }}</p>
                @if($campaign->target_amount)<p class="mt-3 font-semibold">{{ money($campaign->raised) }} raised of {{ money($campaign->target_amount) }}</p>@endif
                <div class="prose-content mt-4">{!! $campaign->description !!}</div>
            @else
                <p class="mt-2">Your offering supports temple seva, annadan, gau seva and assistance to those in need.</p>
            @endif
        </div>
        <form method="post" action="{{ route('donate.store') }}" class="card h-fit space-y-4 p-4 sm:p-6" x-data="{ amount: @js(old('amount', (string) ($amounts[1] ?? $amounts[0]))) }">@csrf
            <input type="hidden" name="campaign_id" value="{{ $campaign?->id }}">
            <h2 class="text-xl text-maroon">Make a donation</h2>
            <div class="grid grid-cols-4 gap-2">
                @foreach($amounts as $a)<button type="button" class="btn btn-sm" :class="amount == {{ $a }} ? 'btn-primary' : 'btn-outline'" @click="amount = '{{ $a }}'">{{ money($a) }}</button>@endforeach
            </div>
            <x-field name="amount" label="Amount (₹)" type="number" :required="true" :min="$min" step="1" x-model="amount"/>
            <x-field name="name" label="Full name" :required="true" :value="auth()->user()?->name"/>
            <x-field name="mobile" label="Mobile number" type="tel" :required="true" :value="auth()->user()?->mobile" inputmode="numeric"/>
            <x-field name="email" label="Email (for receipt)" type="email" :value="auth()->user()?->email"/>
            <x-field name="pan" label="PAN (optional)" maxlength="10"/>
            <x-field name="address" label="Address (optional)" type="textarea" :rows="2"/>
            <x-field name="message" label="Sankalp / message (optional)"/>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_anonymous" value="1" class="accent-orange-600" @checked(old('is_anonymous'))> Do not show my name publicly</label>
            <button class="btn btn-primary w-full" data-once><x-lucide-heart-handshake class="size-4"/> Donate securely</button>
            <p class="text-center text-xs text-stone-500">A donation acknowledgement is issued. It is not a tax exemption certificate unless stated. <a class="underline" href="{{ url('donation-policy') }}">Donation policy</a></p>
        </form>
    </div>
</x-layout>
