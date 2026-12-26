@props(['title' => 'Admin'])
@php
    $user = auth()->user();
    $groups = collect(\App\Admin\Registry::all())->filter(fn ($r) => $user->can($r->key.'.view') || $user->can($r->key.'.manage'))->groupBy('group');
    $fixed = array_filter([
        ['admin.dashboard', 'Dashboard', 'layout-dashboard', true],
        ['admin.bookings.index', 'Bookings & Orders', 'calendar-check', $user->can('bookings.view')],
        ['admin.payments.index', 'Finance & Payments', 'indian-rupee', $user->can('payments.view')],
        ['admin.reports', 'Reports', 'file-spreadsheet', $user->can('reports.view')],
        ['admin.analytics', 'Analytics', 'chart-column', $user->can('analytics.view')],
        ['admin.users.index', 'Users', 'users', $user->can('users.manage')],
        ['admin.roles', 'Roles & Permissions', 'shield', $user->hasRole('super-admin')],
        ['admin.settings', 'Settings', 'settings', $user->can('settings.manage')],
    ], fn ($i) => $i[3]);
    $newEnquiries = $user->can('enquiries.view') ? \App\Models\Enquiry::where('status', 'new')->count() : 0;
    $newKumbh = $user->can('kumbh-registrations.view') ? \App\Models\KumbhRegistration::where('status', 'new')->count() : 0;
    $current = request()->route('resource');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} | Admin</title>
    <link rel="icon" href="{{ brand_logo('favicon') }}">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-stone-50" x-data="{ side: false }">
<div x-cloak x-show="side" class="fixed inset-0 z-30 bg-black/50 lg:hidden" @click="side = false"></div>
<aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full overflow-y-auto bg-maroon text-white transition-transform lg:translate-x-0" :class="side && '!translate-x-0'">
    <div class="flex items-center justify-between p-4">
        <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2"><img src="{{ brand_logo() }}" alt="" class="size-10 shrink-0"><span class="min-w-0 font-display leading-tight text-gold">{{ site_name() }}</span></a>
        <button type="button" class="rounded p-2 hover:bg-white/10 lg:hidden" @click="side = false" aria-label="Close menu"><x-lucide-x class="size-5"/></button>
    </div>
    <nav class="px-2 pb-8 text-sm">
        @foreach($fixed as [$route, $label, $icon])
            <a href="{{ route($route) }}" @class(['flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-white/10', 'bg-primary' => request()->routeIs(str_replace('.index', '.*', $route))])><x-dynamic-component :component="'lucide-'.$icon" class="size-4"/>{{ $label }}</a>
        @endforeach
        @foreach($groups as $group => $items)
            <p class="mt-4 mb-1 px-3 text-[11px] uppercase tracking-wider text-gold">{{ $group }}</p>
            @foreach($items as $r)
                <a href="{{ route('admin.resource.index', $r->key) }}" @class(['flex items-center gap-2 rounded-lg px-3 py-1.5 hover:bg-white/10', 'bg-primary' => $current === $r->key])><x-dynamic-component :component="'lucide-'.$r->icon" class="size-4"/>{{ $r->title }}</a>
            @endforeach
        @endforeach
    </nav>
</aside>
<div class="lg:pl-64">
    <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b bg-white px-4">
        <button class="lg:hidden" @click="side = true" aria-label="Menu"><x-lucide-menu class="size-6"/></button>
        <form action="{{ route('admin.bookings.index') }}" class="hidden sm:block"><input class="input !py-1.5 w-72" name="q" placeholder="Search bookings by reference or mobile"></form>
        <div class="ml-auto flex items-center gap-3">
            <x-language-switch/>
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" class="relative p-1" aria-label="Alerts"><x-lucide-bell class="size-5"/>@if($newEnquiries + $newKumbh)<span class="absolute -right-1 -top-1 rounded-full bg-primary px-1 text-[10px] text-white">{{ $newEnquiries + $newKumbh }}</span>@endif</button>
                <div x-cloak x-show="open" @click.outside="open = false" class="card absolute right-0 top-9 w-64 p-2 text-sm">
                    @if($user->can('enquiries.view'))<a class="block rounded px-3 py-2 hover:bg-cream" href="{{ route('admin.resource.index', ['enquiries', 'status' => 'new']) }}">{{ $newEnquiries }} new enquiries</a>@endif
                    @if($user->can('kumbh-registrations.view'))<a class="block rounded px-3 py-2 hover:bg-cream" href="{{ route('admin.resource.index', ['kumbh-registrations', 'status' => 'new']) }}">{{ $newKumbh }} new Kumbh registrations</a>@endif
                </div>
            </div>
            <a href="{{ route('home') }}" target="_blank" class="btn btn-outline btn-sm"><x-lucide-external-link class="size-4"/><span class="hidden sm:inline">Website</span></a>
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" class="flex items-center gap-1 text-sm font-semibold"><x-lucide-circle-user class="size-5"/><span class="hidden sm:inline">{{ $user->name }}</span></button>
                <div x-cloak x-show="open" @click.outside="open = false" class="card absolute right-0 top-9 w-48 p-2 text-sm">
                    <a class="block rounded px-3 py-2 hover:bg-cream" href="{{ route('account', 'profile') }}">My profile and password</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="w-full rounded px-3 py-2 text-left hover:bg-cream">Logout</button></form>
                </div>
            </div>
        </div>
    </header>
    <main class="min-w-0 p-4 sm:p-6">
        <x-alerts/>
        {{ $slot }}
    </main>
</div>
</body>
</html>
