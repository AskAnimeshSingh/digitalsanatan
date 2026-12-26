@php
    $parent = ['puja' => ['Puja' => route('pujas.index')], 'chadhava' => ['Chadhava' => route('chadhava.index')], 'kumbh' => ['Ardh Kumbh 2028' => route('kumbh.index')]][$service->type];
    $packages = $service->activePackages;
    $selected = (int) old('service_package_id', $packages->first()?->id);
@endphp
<x-layout :title="$service->title" :description="$service->excerpt" :model="$service" :image="media_url($service->image)" :crumbs="$parent + [$service->title => null]"
    :schema="$packages->isNotEmpty() ? [['@type' => 'Service', 'name' => $service->title, 'description' => $service->excerpt, 'provider' => ['@id' => url('/').'#org'], 'offers' => ['@type' => 'AggregateOffer', 'priceCurrency' => 'INR', 'lowPrice' => $packages->min('price'), 'highPrice' => $packages->max('price')]]] : []">
    <div class="container-x section grid gap-8 lg:grid-cols-[3fr_2fr]">
        <div class="min-w-0">
            <x-img :path="$service->image" :alt="$service->title" :eager="true" sizes="(min-width: 1024px) 60vw, 100vw" class="aspect-video w-full rounded-2xl"/>
            <h1 class="mt-5 text-3xl text-maroon">{{ $service->title }}</h1>
            <p class="mt-1 text-sm text-stone-600">
                @if($service->temple)<a class="text-primary font-semibold" href="{{ route('temples.show', $service->temple->slug) }}">{{ $service->temple->name }}, {{ $service->temple->city }}</a>@endif
                @if($service->duration) · {{ $service->duration }}@endif
            </p>
            <p class="mt-3">{{ $service->excerpt }}</p>
            <a href="#book" class="btn btn-primary mt-3 lg:hidden">Book now</a>
            @foreach(['description' => 'About this seva', 'benefits' => 'Benefits', 'rituals' => 'Rituals'] as $field => $label)
                @if($service->{$field})<h2 class="mt-6 text-2xl text-maroon">{{ $label }}</h2><div class="prose-content">{!! $service->{$field} !!}</div>@endif
            @endforeach
            @if($service->gallery)<div class="mt-6 grid grid-cols-3 gap-3">@foreach($service->gallery as $g)<x-img :path="$g" :alt="$service->title" class="aspect-square w-full rounded-xl"/>@endforeach</div>@endif
        </div>

        <div id="book" class="scroll-mt-28">
            @if($packages->isEmpty())
                <x-empty>Booking is not open for this seva yet.</x-empty>
            @else
                <form method="post" action="{{ route('book', $service) }}" class="card space-y-4 p-4 sm:p-6"
                      x-data="{ pkg: {{ $selected }}, qty: {{ (int) old('quantity', 1) }}, date: @js(old('booking_date', '')), packages: @js($packages->mapWithKeys(fn ($p) => [$p->id => ['price' => (float) $p->price, 'max' => $p->max_members]])) }">
                    @csrf
                    <h2 class="text-xl text-maroon">Book this seva</h2>
                    <fieldset class="space-y-2">
                        <legend class="label">Select package *</legend>
                        @foreach($packages as $p)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3" :class="pkg == {{ $p->id }} ? 'border-primary bg-primary/5' : 'border-stone-200'">
                                <input type="radio" name="service_package_id" value="{{ $p->id }}" x-model.number="pkg" class="mt-1 accent-orange-600" required>
                                <span class="flex-1"><strong class="block">{{ $p->name }}</strong><span class="text-xs text-stone-500">{{ $p->description }} {{ $p->max_members > 1 ? 'Up to '.$p->max_members.' devotees.' : '' }}</span></span>
                                <span class="font-bold text-maroon">{{ money($p->price) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    @if($service->requires_date)
                        <x-field name="booking_date" label="Date" type="date" :required="true" :min="$minDate" :max="$service->available_until?->toDateString()" x-model="date"/>
                    @endif
                    @if($service->requires_slot)
                        <div><label class="label" for="slot">Time slot *</label>
                            <select id="slot" name="service_slot_id" class="input" required>
                                <option value="">Choose a slot</option>
                                @foreach($service->slots as $slot)
                                    <option value="{{ $slot->id }}" @selected(old('service_slot_id') == $slot->id) @if($slot->date) x-show="!date || date === '{{ $slot->date->toDateString() }}'" :disabled="date && date !== '{{ $slot->date->toDateString() }}'" @endif>{{ $slot->date?->format('d M') }} {{ $slot->start_time }}{{ $slot->end_time ? ' - '.$slot->end_time : '' }}</option>
                                @endforeach
                            </select></div>
                    @endif
                    @if($service->allows_quantity)<x-field name="quantity" label="Quantity" type="number" :value="1" min="1" max="50" x-model.number="qty"/>@endif
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-field name="name" label="Devotee full name" :required="true" :value="auth()->user()?->name" class="sm:col-span-2"/>
                        <x-field name="mobile" label="Mobile number" type="tel" :required="true" :value="auth()->user()?->mobile" inputmode="numeric"/>
                        <x-field name="email" label="Email (for receipt)" type="email" :value="auth()->user()?->email"/>
                        <x-field name="gotra" label="Gotra" :value="auth()->user()?->gotra"/>
                        <x-field name="rashi" label="Rashi (optional)"/>
                        <x-field name="nakshatra" label="Nakshatra (optional)"/>
                        <x-field name="dob" label="Date of birth (optional)" type="date"/>
                    </div>
                    <div x-data="{ names: @js(array_values(array_column((array) old('family_members', []), 'name'))) }" x-show="(packages[pkg]?.max ?? 1) > 1">
                        <span class="label">Family members</span>
                        <template x-for="(n, i) in names" :key="i">
                            <div class="mb-2 flex gap-2"><input class="input" :name="`family_members[${i}][name]`" x-model="names[i]" placeholder="Name"><button type="button" class="btn btn-outline btn-sm" @click="names.splice(i, 1)">×</button></div>
                        </template>
                        <button type="button" class="text-sm font-semibold text-primary" x-show="names.length < (packages[pkg]?.max ?? 1) - 1" @click="names.push('')">+ Add family member</button>
                    </div>
                    @if($service->has_prasad)<x-field name="address" label="Prasad delivery address" type="textarea" :required="true"/>@endif
                    <x-field name="sankalp" label="Sankalp (wish / purpose)" type="textarea" :rows="2"/>
                    <x-field name="instructions" label="Special instructions" type="textarea" :rows="2"/>
                    @if(\App\Services\BookingService::gstRate())<p class="text-right text-xs text-stone-500">Total includes {{ \App\Services\BookingService::gstRate() }}% GST</p>@endif
                    <div class="flex items-center justify-between border-t pt-3"><span>Total</span><strong class="text-2xl text-maroon" x-text="'₹' + (Math.round((packages[pkg]?.price ?? 0) * {{ $service->allows_quantity ? 'Math.max(1, qty || 1)' : '1' }} * {{ 100 + \App\Services\BookingService::gstRate() }}) / 100).toLocaleString('en-IN')"></strong></div>
                    <button class="btn btn-primary w-full" data-once><x-lucide-lock class="size-4"/> Proceed to payment</button>
                    <p class="text-center text-xs text-stone-500">By continuing you accept our <a class="underline" href="{{ url('refund-and-cancellation-policy') }}">refund policy</a>.</p>
                </form>
            @endif
        </div>
    </div>
</x-layout>
