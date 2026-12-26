<x-admin.layout title="User">
    <a class="text-sm text-primary" href="{{ route('admin.users.index') }}">← Users</a>
    <h1 class="mb-4 text-2xl text-maroon">{{ $user->exists ? $user->name : 'Add user' }}</h1>
    <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card grid gap-3 p-4 sm:grid-cols-2">@csrf @if($user->exists) @method('put') @endif
        <x-field name="name" label="Name" :value="$user->name" :required="true"/>
        <x-field name="email" label="Email" type="email" :value="$user->email"/>
        <x-field name="mobile" label="Mobile" :value="$user->mobile"/>
        <x-field name="password" :label="$user->exists ? 'New password (blank = keep)' : 'Password'" type="password" :required="! $user->exists"/>
        <x-field name="city" label="City" :value="$user->city"/><x-field name="state" label="State" :value="$user->state"/>
        @role('super-admin')
            <fieldset class="sm:col-span-2"><legend class="label">Staff roles (none = devotee)</legend><div class="flex flex-wrap gap-4">@foreach($roles as $role)<label class="text-sm"><input type="checkbox" name="roles[]" value="{{ $role }}" @checked($user->exists && $user->hasRole($role))> {{ $role }}</label>@endforeach</div></fieldset>
        @endrole
        <label class="text-sm font-semibold"><input type="checkbox" name="is_active" value="1" @checked($user->exists ? $user->is_active : true)> Active (uncheck to suspend)</label>
        <button class="btn btn-primary sm:col-span-2">Save user</button>
    </form>
    @if($user->exists)
        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            <div class="card p-4 text-sm"><h2 class="font-semibold">Bookings</h2>@forelse($bookings as $b)<a class="block py-1 text-primary" href="{{ route('admin.bookings.show', $b) }}">{{ $b->reference }} · {{ money($b->amount) }}</a>@empty <p class="text-stone-400">None</p>@endforelse</div>
            <div class="card p-4 text-sm"><h2 class="font-semibold">Payments</h2>@forelse($payments as $p)<a class="block py-1 text-primary" href="{{ route('admin.payments.show', $p) }}">{{ money($p->amount) }} · {{ $p->status }}</a>@empty <p class="text-stone-400">None</p>@endforelse</div>
            <div class="card p-4 text-sm"><h2 class="font-semibold">Recent activity</h2>@forelse($activity as $a)<p class="py-1">{{ $a->created_at->format('d M H:i') }} {{ $a->description }}</p>@empty <p class="text-stone-400">None</p>@endforelse</div>
        </div>
    @endif
</x-admin.layout>
