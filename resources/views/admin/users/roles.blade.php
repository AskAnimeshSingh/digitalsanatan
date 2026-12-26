<x-admin.layout title="Roles">
    <h1 class="mb-2 text-2xl text-maroon">Roles & permissions</h1>
    <p class="mb-3 text-sm text-stone-500">super-admin always has every permission.</p>
    <form method="post" action="{{ route('admin.roles.save') }}">@csrf
        <div class="table-wrap max-h-[70vh]"><table class="table"><thead class="sticky top-0"><tr><th>Permission</th>@foreach($roles->where('name', '!=', 'super-admin') as $role)<th>{{ $role->name }}</th>@endforeach</tr></thead><tbody>
            @foreach($permissions as $permission)<tr><td>{{ $permission }}</td>@foreach($roles->where('name', '!=', 'super-admin') as $role)<td><input type="checkbox" name="permissions[{{ $role->id }}][{{ $permission }}]" value="1" @checked($role->permissions->contains('name', $permission))></td>@endforeach</tr>@endforeach
        </tbody></table></div>
        <div class="mt-3 flex flex-wrap gap-2"><input class="input sm:w-64" name="new_role" placeholder="New role name (optional)"><button class="btn btn-primary">Save roles</button></div>
    </form>
</x-admin.layout>
