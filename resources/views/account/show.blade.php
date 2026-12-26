<x-layout :title="$tabs[$tab]" :noindex="true">
    <div class="container-x section grid grid-cols-1 gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
        <aside class="card h-fit min-w-0 p-2">
            <div class="flex gap-1 overflow-x-auto lg:block">
                @foreach($tabs as $key => $label)<a href="{{ route('account', $key === 'overview' ? null : $key) }}" @class(['block shrink-0 rounded-lg px-3 py-2 text-sm font-semibold whitespace-nowrap', 'bg-primary text-white' => $tab === $key, 'hover:bg-cream' => $tab !== $key])>{{ $label }}</a>@endforeach
                <a href="{{ route('reels.create') }}" class="block shrink-0 rounded-lg px-3 py-2 text-sm font-semibold whitespace-nowrap hover:bg-cream">Upload Video / Blog</a>
                <form method="post" action="{{ route('logout') }}" class="shrink-0">@csrf<button class="w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-red-700 hover:bg-cream">Logout</button></form>
            </div>
        </aside>
        <div class="min-w-0">
            <h1 class="mb-4 text-2xl text-maroon">{{ $tabs[$tab] }}</h1>
            @if($tab === 'overview')
                <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">@foreach($counts as $label => $value)<div class="card p-4"><p class="text-xs text-stone-500">{{ $label }}</p><p class="text-2xl font-bold text-maroon">{{ $value }}</p></div>@endforeach</div>
            @endif

            @if(in_array($tab, ['overview', 'pujas', 'chadhava', 'seva', 'prasad']))
                @forelse($rows as $b)
                    <a href="{{ route('account.booking', $b->reference) }}" class="card mb-3 flex flex-wrap items-center justify-between gap-2 p-4">
                        <span><strong class="block">{{ $b->service_title }}</strong><span class="text-xs text-stone-500">{{ $b->reference }} · {{ $b->package_name }} @if($b->booking_date)· {{ $b->booking_date->format('d M Y') }}@endif</span>
                            @if($tab === 'prasad')<span class="block text-xs">{{ $b->tracking_number ? $b->courier.' '.$b->tracking_number : 'Not dispatched yet' }}</span>@endif</span>
                        <span class="text-right"><strong>{{ money($b->amount) }}</strong><span class="badge ml-2">{{ $b->statusLabel() }}</span></span>
                    </a>
                @empty <x-empty>No bookings yet.</x-empty> @endforelse
            @elseif($tab === 'donations')
                @forelse($rows as $d)
                    <div class="card mb-3 flex flex-wrap items-center justify-between gap-2 p-4">
                        <span><strong class="block">{{ $d->campaign?->title ?? 'General Donation' }}</strong><span class="text-xs text-stone-500">{{ $d->reference }} · {{ $d->created_at->format('d M Y') }}</span></span>
                        <span><strong>{{ money($d->amount) }}</strong> <span class="badge">{{ ucfirst($d->status) }}</span>
                            @if($p = $d->payments->firstWhere('status', 'paid'))<a class="btn btn-outline btn-sm ml-2" href="{{ route('payment.receipt', $p) }}">Receipt</a>@endif</span>
                    </div>
                @empty <x-empty>No donations yet.</x-empty> @endforelse
            @elseif($tab === 'registrations')
                @forelse($rows as $r)<div class="card mb-3 p-4"><strong>{{ $r->reference }}</strong> <span class="badge">{{ ucfirst(str_replace('_', ' ', $r->status)) }}</span><p class="text-sm">{{ $r->visitors }} visitor(s) · {{ $r->visit_date?->format('d M Y') ?? 'date not decided' }}</p></div>
                @empty <x-empty>No registrations yet. <a class="text-primary underline" href="{{ route('kumbh.register') }}">Register for Ardh Kumbh 2027</a></x-empty> @endforelse
            @elseif($tab === 'payments')
                @if($rows->isEmpty())<x-empty>No payments yet.</x-empty>@else
                <div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Reference</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>
                    @foreach($rows as $p)<tr><td>{{ $p->created_at->format('d M Y') }}</td><td><a class="text-primary" href="{{ route('payment.status', $p) }}">{{ $p->payable?->reference }}</a></td><td>{{ money($p->amount) }}</td><td>{{ ucfirst(str_replace('_', ' ', $p->status)) }}</td><td>@if($p->receipt)<a class="btn btn-outline btn-sm" href="{{ route('payment.receipt', $p) }}">Receipt</a>@endif</td></tr>@endforeach
                </tbody></table></div>@endif
            @elseif($tab === 'notifications')
                @forelse($rows as $n)<div @class(['card mb-2 p-4', 'border-primary/60' => ! $n->read_at])><strong>{{ $n->data['title'] ?? '' }}</strong><p class="text-sm">{{ $n->data['body'] ?? '' }}</p><p class="text-xs text-stone-500">{{ $n->created_at->diffForHumans() }} @if($n->data['url'] ?? null)· <a class="text-primary" href="{{ $n->data['url'] }}">Open</a>@endif</p></div>
                @empty <x-empty>No notifications.</x-empty> @endforelse
                <button type="button" class="btn btn-outline btn-sm" @click="$store.me.mark($store.me.items.length ? $store.me.items.map(i => i.id) : [0])" x-data>Mark all as read</button>
            @elseif($tab === 'favorites')
                @forelse($rows as $f)
                    @if($item = $f->favoritable)
                        <div class="card mb-2 flex items-center justify-between p-3"><span><strong>{{ $item->name ?? $item->title }}</strong> <span class="badge">{{ class_basename($item) }}</span></span>
                            <a class="btn btn-outline btn-sm" href="{{ match(class_basename($item)) { 'Temple' => route('temples.show', $item->slug), 'Darshan' => route('darshan.show', $item->id), 'Article' => route('library.show', $item->slug), default => route('temples.index', ['deity' => $item->slug]) } }}">Open</a></div>
                    @endif
                @empty <x-empty>Nothing saved yet.</x-empty> @endforelse
            @elseif($tab === 'profile')
                <form method="post" action="{{ route('account.profile') }}" enctype="multipart/form-data" class="card grid gap-3 p-5 sm:grid-cols-2">@csrf
                    <x-field name="name" label="Name" :value="auth()->user()->name" :required="true"/>
                    <x-field name="email" label="Email" type="email" :value="auth()->user()->email"/>
                    <x-field name="mobile" label="Mobile" :value="auth()->user()->mobile"/>
                    <x-field name="gotra" label="Gotra" :value="auth()->user()->gotra"/>
                    <x-field name="city" label="City" :value="auth()->user()->city"/>
                    <x-field name="state" label="State" :value="auth()->user()->state"/>
                    <x-field name="photo" label="Profile photo" type="file" accept="image/*"/>
                    <div class="text-sm"><span class="label">Notify me by</span>
                        <label class="mr-4"><input type="checkbox" name="pref_email" value="1" @checked(auth()->user()->notification_prefs['email'] ?? true)> Email</label>
                        <label><input type="checkbox" name="pref_sms" value="1" @checked(auth()->user()->notification_prefs['sms'] ?? true)> SMS / WhatsApp</label></div>
                    <button class="btn btn-primary sm:col-span-2">Save profile</button>
                </form>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div class="card p-5"><h2 class="text-lg text-maroon">Family members</h2>
                        @foreach($members as $m)<form method="post" action="{{ route('account.remove', ['member', $m->id]) }}" class="flex justify-between gap-2 py-1 text-sm">@csrf @method('delete')<span class="min-w-0 break-words">{{ $m->name }} <span class="text-stone-500">{{ $m->relation }}</span></span><button class="shrink-0 text-red-700">Remove</button></form>@endforeach
                        <form method="post" action="{{ route('account.members') }}" class="mt-2 space-y-2">@csrf<input class="input" name="name" placeholder="Name" required><input class="input" name="relation" placeholder="Relation"><input class="input" name="gotra" placeholder="Gotra"><button class="btn btn-outline btn-sm">Add member</button></form></div>
                    <div class="card p-5"><h2 class="text-lg text-maroon">Address book</h2>
                        @foreach($addresses as $a)<form method="post" action="{{ route('account.remove', ['address', $a->id]) }}" class="flex justify-between gap-2 py-1 text-sm">@csrf @method('delete')<span class="min-w-0 break-words">{{ $a->label }}: {{ $a->line1 }}, {{ $a->city }} {{ $a->pincode }}</span><button class="shrink-0 text-red-700">Remove</button></form>@endforeach
                        <form method="post" action="{{ route('account.addresses') }}" class="mt-2 grid gap-2 sm:grid-cols-2">@csrf
                            @foreach(['label' => 'Label', 'name' => 'Name', 'mobile' => 'Mobile', 'line1' => 'Address', 'city' => 'City', 'state' => 'State', 'pincode' => 'PIN'] as $n => $ph)<input class="input" name="{{ $n }}" placeholder="{{ $ph }}" required>@endforeach
                            <button class="btn btn-outline btn-sm">Add address</button></form></div>
                    <form method="post" action="{{ route('account.password') }}" class="card space-y-2 p-5 md:col-span-2">@csrf<h2 class="text-lg text-maroon">Change password</h2>
                        <input class="input" type="password" name="current_password" placeholder="Current password" required><input class="input" type="password" name="password" placeholder="New password" required><input class="input" type="password" name="password_confirmation" placeholder="Confirm new password" required><button class="btn btn-outline btn-sm">Change password</button></form>
                </div>
            @endif

            @if(isset($rows) && $rows instanceof \Illuminate\Contracts\Pagination\Paginator)<div class="mt-4">{{ $rows->links() }}</div>@endif
        </div>
    </div>
</x-layout>
