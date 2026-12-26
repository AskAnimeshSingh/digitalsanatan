<x-admin.layout title="Users">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><h1 class="text-2xl text-maroon">Users</h1>
        <div class="flex gap-2">@foreach(['csv' => 'CSV', 'xlsx' => 'Excel'] as $f => $l)<a class="btn btn-outline btn-sm" href="{{ route('admin.users.export', request()->query() + ['format' => $f]) }}">{{ $l }}</a>@endforeach<a class="btn btn-primary btn-sm" href="{{ route('admin.users.create') }}">Add user</a></div></div>
    <form class="mb-3 flex flex-wrap gap-2"><input class="input sm:w-64" name="q" value="{{ request('q') }}" placeholder="Name, email, mobile"><select class="input sm:w-40" name="kind" aria-label="Kind"><option value="">Everyone</option><option value="devotee" @selected(request('kind') === 'devotee')>Devotees</option><option value="staff" @selected(request('kind') === 'staff')>Staff</option></select><button class="btn btn-outline btn-sm">Filter</button></form>
    <div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Email</th><th>Mobile</th><th>Roles</th><th>Status</th><th>Last login</th><th></th></tr></thead><tbody>
        @foreach($users as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->mobile }}</td><td>{{ $u->roles->pluck('name')->implode(', ') ?: 'devotee' }}</td><td><span class="badge">{{ $u->is_active ? 'Active' : 'Suspended' }}</span></td><td class="text-xs">{{ $u->last_login_at?->format('d M Y H:i') }} {{ $u->last_login_ip }}</td><td><a class="text-primary font-semibold" href="{{ route('admin.users.edit', $u) }}">Open</a></td></tr>@endforeach
    </tbody></table></div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-admin.layout>
