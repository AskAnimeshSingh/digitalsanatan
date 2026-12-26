@php
    $packages = $service->activePackages;
    $selected = (int) old('service_package_id', $packages->first()?->id);
    $images = array_values(array_filter(array_merge([$service->image], (array) $service->gallery)));
    $addons = $service->activeAddons;
    $gst = \App\Services\BookingService::gstRate();
    $genders = ['Male', 'Female', 'Other'];
    $gotras = ['Agastya', 'Angirasa', 'Atri', 'Aupamanyava', 'Bharadwaj', 'Bhargava', 'Bhrigu', 'Chandratre', 'Dalbhya', 'Dhananjaya', 'Galava', 'Garg', 'Gautam', 'Harita', 'Jamadagni', 'Kapil', 'Kashyap', 'Kaundinya', 'Kaushik', 'Koushal', 'Kratu', 'Krishnatreya', 'Kutsa', 'Lohit', 'Maitreya', 'Mandavya', 'Marichi', 'Moudgalya', 'Mudgala', 'Naidhruva', 'Parashar', 'Pulaha', 'Pulastya', 'Sankhyayan', 'Sankritya', 'Saunaka', 'Shandilya', 'Shrivatsa', 'Suryadhwaja', 'Upamanyu', 'Vainya', 'Vashishtha', 'Vatsa', 'Vishnuvardhan', 'Vishwamitra', 'Other'];
    $steps = ['step-package' => 'Package *', 'step-devotees' => 'Participants *', 'step-offering' => 'Offerings (optional)', 'step-pay' => 'Pay *'];
@endphp
<x-layout :title="$service->title" :description="$service->excerpt" :model="$service" :image="media_url($service->image)" :crumbs="['Chadhava' => route('chadhava.index'), $service->title => null]"
    :schema="$packages->isNotEmpty() ? [['@type' => 'Service', 'name' => $service->title, 'description' => $service->excerpt, 'provider' => ['@id' => url('/').'#org'], 'offers' => ['@type' => 'AggregateOffer', 'priceCurrency' => 'INR', 'lowPrice' => $packages->min('price'), 'highPrice' => $packages->max('price')]]] : []">
    <div x-data="{
            pkg: {{ $selected }}, qty: {{ (int) old('quantity', 1) }}, date: @js(old('booking_date', '')), members: @js(array_values((array) old('family_members', []))), chosen: @js(array_map('strval', (array) old('addons', []))), sending: false,
            addons: @js((object) $addons->mapWithKeys(fn ($a) => [$a->id => ['name' => $a->name, 'price' => (float) $a->price]])->all()),
            packages: @js($packages->mapWithKeys(fn ($p) => [$p->id => ['name' => $p->name, 'price' => (float) $p->price, 'max' => (int) $p->max_members]])),
            get current() { return this.packages[this.pkg] ?? { name: '', price: 0, max: 1 } },
            money(value) { return '₹' + value.toLocaleString('en-IN', { maximumFractionDigits: 2 }) },
            get base() { return this.current.price * {{ $service->allows_quantity ? 'Math.max(1, this.qty || 1)' : '1' }} },
            get picked() { return this.chosen.map((id) => this.addons[id]).filter(Boolean) },
            get subtotal() { return this.base + this.picked.reduce((sum, a) => sum + a.price, 0) },
            get tax() { return Math.round(this.subtotal * {{ $gst }}) / 100 },
            get total() { return this.money(this.subtotal + this.tax) },
            trim() { this.members = this.members.slice(0, Math.max(0, this.current.max - 1)) },
        }" @pageshow.window="sending = false" class="container-x section grid gap-x-6 gap-y-4 lg:grid-cols-2 lg:items-start lg:pt-4">


        <div class="min-w-0">
            <div x-data="{ shown: 0, from: 0, count: {{ count($images) }}, go(step) { this.shown = (this.shown + step + this.count) % this.count } }">
                <div class="relative" @touchstart.passive="from = $event.changedTouches[0].clientX" @touchend.passive="let moved = $event.changedTouches[0].clientX - from; if (count > 1 && Math.abs(moved) > 40) go(moved < 0 ? 1 : -1)">
                    @forelse($images as $i => $image)
                        <div x-show="shown === {{ $i }}" @if($i) x-cloak @endif><x-img :path="$image" :alt="$service->title.' photo '.($i + 1)" :eager="$i === 0" sizes="(min-width: 1024px) 50vw, 100vw" class="aspect-[4/3] w-full rounded-2xl object-cover lg:aspect-[16/9]"/></div>
                    @empty
                        <x-img :alt="$service->title" class="aspect-[4/3] w-full rounded-2xl lg:aspect-[16/9]"/>
                    @endforelse
                    @if(count($images) > 1)
                        <button type="button" @click="go(-1)" class="absolute left-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 shadow" aria-label="Previous photo"><x-lucide-chevron-left class="size-5"/></button>
                        <button type="button" @click="go(1)" class="absolute right-3 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-white/90 shadow" aria-label="Next photo"><x-lucide-chevron-right class="size-5"/></button>
                    @endif
                </div>
                @if(count($images) > 1)
                    <div class="mt-2 flex gap-2 overflow-x-auto">
                        @foreach($images as $i => $image)
                            <button type="button" @click="shown = {{ $i }}" :class="shown === {{ $i }} ? 'border-primary' : 'border-transparent'" class="shrink-0 overflow-hidden rounded-xl border-2" aria-label="Show photo {{ $i + 1 }}">
                                <x-img :path="$image" alt="" sizes="96px" class="h-14 w-20 object-cover"/>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <h1 class="mt-3 text-2xl text-maroon sm:text-3xl">{{ $service->title }}</h1>
            @if($service->temple)<p class="mt-2 text-sm"><x-lucide-map-pin class="inline size-4 text-primary"/> <a class="font-semibold hover:text-primary" href="{{ route('temples.show', $service->temple->slug) }}">{{ $service->temple->name }}, {{ $service->temple->city }}</a></p>@endif
            @if($service->requires_date && $packages->isNotEmpty())
                <div class="mt-3">
                    <x-field name="booking_date" label="Choose your offering day" type="date" :required="true" :min="$minDate" :max="$service->available_until?->toDateString()" x-model="date" form="chadhava-form"/>
                    <p class="mt-1 text-xs text-stone-500">Pick any day from {{ \Illuminate\Support\Carbon::parse($minDate)->format('d/m/Y') }}. Bookings close {{ $service->advance_days }} day(s) before the offering.</p>
                </div>
            @endif
            <p class="mt-3">{{ $service->excerpt }}</p>

            @if($packages->isNotEmpty())
                <nav class="card mt-4 bg-cream p-3" aria-label="Booking steps">
                    <ol class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach($steps as $anchor => $label)
                            <li><a href="#{{ $anchor }}" class="flex items-center gap-2 h-full rounded-xl border border-gold/40 bg-white px-2 py-2 text-xs font-semibold hover:border-primary"><span class="grid size-5 shrink-0 place-items-center rounded-full bg-primary text-[11px] text-white">{{ $loop->iteration }}</span>{{ $label }}</a></li>
                        @endforeach
                    </ol>
                </nav>

                    <section id="step-package" class="card mt-4 scroll-mt-24 p-4 lg:scroll-mt-28">
                        <h2 class="text-xl text-maroon"><span class="mr-2 inline-grid size-8 place-items-center rounded-full bg-primary font-sans text-sm font-bold text-white">1</span>Select a Package</h2>
                        <p class="mt-1 text-sm text-stone-600">Based on how many devotees are taking part.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            @foreach($packages as $p)
                                <label class="relative block cursor-pointer rounded-xl border-2 p-3" :class="pkg == {{ $p->id }} ? 'border-primary bg-primary/5' : 'border-stone-200'">
                                    <input type="radio" name="service_package_id" value="{{ $p->id }}" x-model.number="pkg" @change="$nextTick(() => trim())" form="chadhava-form" class="absolute right-3 top-3 size-4 accent-orange-600" required>
                                    <strong class="block pr-6">{{ $p->name }}</strong>
                                    <span class="block text-xs text-stone-500">{{ $p->max_members > 1 ? ($p->min_members < $p->max_members && $p->min_members > 1 ? $p->min_members.'–'.$p->max_members : $p->max_members).' persons' : '1 person' }}</span>
                                    <span class="mt-1 block text-xl font-bold text-primary">{{ money($p->price) }}</span>
                                    <span class="block text-xs text-stone-500">{{ money(round($p->price / max(1, $p->min_members > 1 ? $p->min_members : $p->max_members))) }}/person</span>
                                    @if($p->description)
                                        <span class="mt-2 block border-t border-gold/30 pt-2 text-sm"><span class="block text-[11px] font-bold uppercase tracking-wide text-stone-500">Included in package</span>
                                            @foreach(array_filter(array_map('trim', explode(',', $p->description))) as $item)<span class="flex items-start gap-1.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-green-600"/>{{ $item }}</span>@endforeach
                                        </span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </section>
            @endif
        </div>

        <div class="min-w-0">
            @if($packages->isEmpty())
                <x-empty>Booking is not open for this chadhava yet.</x-empty>
            @else
                <form id="chadhava-form" x-ref="form" method="post" action="{{ route('book', $service) }}" class="space-y-4" @submit="sending = true">
                    @csrf
                    <section id="step-devotees" class="card scroll-mt-24 p-4 lg:scroll-mt-28">
                        <h2 class="text-xl text-maroon"><span class="mr-2 inline-grid size-8 place-items-center rounded-full bg-primary font-sans text-sm font-bold text-white">2</span>Participant Details</h2>
                        <p class="mt-1 text-sm text-stone-600"><span x-text="members.length + 1">1</span> / <span x-text="current.max">1</span> members</p>
                        <p class="mt-3 font-semibold text-maroon">Member 1</p>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <x-field name="name" label="Full name" :required="true" :value="auth()->user()?->name" autocomplete="name"/>
                            <x-field name="gotra" label="Gotra" :options="['' => 'Select Gotra'] + array_combine($gotras, $gotras)" :value="auth()->user()?->gotra"/>
                            <x-field name="mobile" label="Phone" type="tel" :required="true" :value="auth()->user()?->mobile" inputmode="numeric" autocomplete="tel"/>
                            <x-field name="whatsapp" label="WhatsApp" type="tel" inputmode="numeric"/>
                            <x-field name="email" label="Email (for receipt)" type="email" :value="auth()->user()?->email"/>
                            <fieldset><legend class="label">Gender <span class="text-red-600">*</span></legend>
                                <div class="flex gap-4 py-2 text-sm">@foreach($genders as $g)<label class="flex items-center gap-1.5"><input type="radio" name="gender" value="{{ $g }}" class="accent-orange-600" required @checked(old('gender') === $g)> {{ $g }}</label>@endforeach</div></fieldset>
                        </div>
                        <template x-for="(m, i) in members" :key="i">
                            <div class="mt-3 border-t border-gold/30 pt-3">
                                <div class="flex items-center justify-between"><p class="font-semibold text-maroon" x-text="{{ \Illuminate\Support\Js::from(__('Member')) }} + ' ' + (i + 2)"></p><button type="button" class="text-sm text-red-700" @click="members.splice(i, 1)">Remove</button></div>
                                <div class="mt-2 grid gap-3 sm:grid-cols-3">
                                    <input class="input" :name="`family_members[${i}][name]`" x-model="m.name" placeholder="Full name" aria-label="Member name" required>
                                    <select class="input" :name="`family_members[${i}][gotra]`" x-model="m.gotra" aria-label="Member gotra"><option value="">Select Gotra</option>@foreach($gotras as $g)<option>{{ $g }}</option>@endforeach</select>
                                    <select class="input" :name="`family_members[${i}][gender]`" x-model="m.gender" aria-label="Member gender"><option value="">Gender</option>@foreach($genders as $g)<option>{{ $g }}</option>@endforeach</select>
                                </div>
                            </div>
                        </template>
                        <button type="button" x-cloak x-show="members.length < current.max - 1" @click="members.push({ name: '', gotra: '', gender: '' })" class="btn btn-outline mt-3 w-full">+ Add another member (<span x-text="current.max - 1 - members.length"></span> more allowed)</button>
                        <p x-show="members.length >= current.max - 1" class="mt-3 text-xs text-stone-500">Maximum <span x-text="current.max"></span> member(s) reached for this package.</p>
                        <details class="mt-3" @if(old('rashi') || old('nakshatra') || old('dob')) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold text-primary">Rashi, Nakshatra, date of birth (optional)</summary>
                            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                <x-field name="rashi" label="Rashi"/>
                                <x-field name="nakshatra" label="Nakshatra"/>
                                <x-field name="dob" label="Date of birth" type="date"/>
                            </div>
                        </details>
                    </section>

                    <section id="step-offering" class="card scroll-mt-24 space-y-3 p-4 lg:scroll-mt-28">
                        <h2 class="text-xl text-maroon"><span class="mr-2 inline-grid size-8 place-items-center rounded-full bg-primary font-sans text-sm font-bold text-white">3</span>Offerings <span class="text-sm text-stone-500">(optional)</span></h2>
                        @if($addons->isNotEmpty())<div class="grid gap-2 sm:grid-cols-3">@endif
                        @foreach($addons as $a)
                            <label class="flex cursor-pointer items-start gap-2 rounded-xl border-2 p-2.5" :class="chosen.includes('{{ $a->id }}') ? 'border-primary bg-primary/5' : 'border-stone-200'">
                                <input type="checkbox" name="addons[]" value="{{ $a->id }}" x-model="chosen" class="size-4 accent-orange-600">
                                <span class="min-w-0 flex-1"><strong class="block text-sm">{{ $a->name }}</strong><span class="block text-xs text-stone-500">{{ $a->description }}</span><span class="block font-bold text-primary">{{ money($a->price) }}</span></span>
                            </label>
                        @endforeach
                        @if($addons->isNotEmpty())</div>@endif
                        @if($service->requires_slot)
                            <div><label class="label" for="slot">Time slot *</label>
                                <select id="slot" name="service_slot_id" class="input" required>
                                    <option value="">Choose a slot</option>
                                    @foreach($service->slots as $slot)
                                        <option value="{{ $slot->id }}" @selected(old('service_slot_id') == $slot->id) @if($slot->date) x-show="!date || date === '{{ $slot->date->toDateString() }}'" :disabled="date && date !== '{{ $slot->date->toDateString() }}'" @endif>{{ $slot->date?->format('d/m/Y') }} {{ $slot->start_time }}{{ $slot->end_time ? ' - '.$slot->end_time : '' }}</option>
                                    @endforeach
                                </select></div>
                        @endif
                        @if($service->allows_quantity)<x-field name="quantity" label="Quantity" type="number" :value="1" min="1" max="50" x-model.number="qty"/>@endif
                        @if($service->has_prasad)<x-field name="address" label="Prasad delivery address" type="textarea" :required="true"/>@endif
                        <div class="grid gap-3 sm:grid-cols-2"><x-field name="sankalp" label="Sankalp (wish or purpose)" type="textarea" :rows="2"/>
                        <x-field name="instructions" label="Special instructions" type="textarea" :rows="2"/></div>
                    </section>

                    <section id="step-pay" class="card scroll-mt-24 p-4 lg:scroll-mt-28">
                        <h2 class="text-xl text-maroon"><span class="mr-2 inline-grid size-8 place-items-center rounded-full bg-primary font-sans text-sm font-bold text-white">4</span>Order Summary</h2>
                        <dl class="mt-3 space-y-2 border-y border-gold/30 py-3 text-sm" aria-live="polite">
                            <div class="flex justify-between gap-3"><dt><span x-text="current.name"></span> package<span x-show="qty > 1"> × <span x-text="qty"></span></span></dt><dd x-text="money(base)"></dd></div>
                            <template x-for="a in picked" :key="a.name"><div class="flex justify-between gap-3"><dt x-text="a.name"></dt><dd x-text="money(a.price)"></dd></div></template>
                            <div class="flex justify-between gap-3 border-t border-dashed border-gold/40 pt-2"><dt>Subtotal</dt><dd x-text="money(subtotal)"></dd></div>
                            <div class="flex justify-between gap-3"><dt>GST ({{ $gst }}%)</dt><dd x-text="money(tax)"></dd></div>
                            <div class="flex items-center justify-between gap-3 border-t border-gold/30 pt-2 text-base font-bold"><dt>Total payable</dt><dd class="text-2xl text-maroon" x-text="total"></dd></div>
                        </dl>
                        <button class="btn btn-primary mt-3 w-full" data-once><x-lucide-lock class="size-4"/> Proceed to payment</button>
                        <p class="mt-2 text-center text-xs text-stone-500">By continuing you accept our <a class="underline" href="{{ url('refund-and-cancellation-policy') }}">refund policy</a>.</p>
                    </section>
                </form>

                {{-- Phone price bar; requestSubmit() makes the browser point at the first missing field. --}}
                <div class="buy-bar fixed inset-x-0 z-30 flex items-center gap-3 border-t border-gold/40 bg-white px-4 py-2 shadow-[0_-4px_16px_rgb(0_0_0/0.08)] lg:hidden">
                    <a href="#step-package" class="min-w-0 flex-1 leading-tight">
                        <strong class="block text-xl text-maroon" x-text="total"></strong>
                        <span class="block truncate text-xs font-semibold text-primary"><span x-text="current.name"></span> · change</span>
                    </a>
                    <button type="button" class="btn btn-primary px-8 py-3" :disabled="sending" @click="$refs.form.requestSubmit()"><x-lucide-flower-2 class="size-4"/> Book</button>
                </div>
            @endif
        </div>

        <div class="min-w-0 lg:col-span-2">
            @if($service->description || $service->benefits || $service->rituals)
                <div x-data="{ open: false }" class="mt-3">
                    <div :class="open ? '' : 'max-h-40 overflow-hidden [mask-image:linear-gradient(black_60%,transparent)]'">
                        @foreach(['description' => 'About this chadhava', 'benefits' => 'Significance', 'rituals' => 'Rituals'] as $field => $label)
                            @if($service->{$field})<h2 class="mt-3 text-xl text-maroon">{{ $label }}</h2><div class="prose-content">{!! $service->{$field} !!}</div>@endif
                        @endforeach
                    </div>
                    <button type="button" class="mt-1 text-sm font-semibold text-primary" @click="open = !open" x-text="open ? {{ \Illuminate\Support\Js::from(__('Show less')) }} : {{ \Illuminate\Support\Js::from(__('Read more')) }}">Read more</button>
                </div>
            @endif
        </div>
    </div>
</x-layout>
