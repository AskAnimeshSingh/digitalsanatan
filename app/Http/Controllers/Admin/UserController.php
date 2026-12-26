<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\Exporter;
use App\Support\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function filtered(Request $request)
    {
        return User::with('roles')
            ->when($request->query('q'), function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('mobile', 'like', $like));
            })
            ->when($request->query('kind') === 'staff', fn ($q) => $q->where('is_staff', true))
            ->when($request->query('kind') === 'devotee', fn ($q) => $q->where('is_staff', false))
            ->latest('id');
    }

    public function index(Request $request)
    {
        return view('admin.users.index', ['users' => $this->filtered($request)->paginate(20)->withQueryString()]);
    }

    public function export(Request $request, Exporter $exporter)
    {
        Activity::log('export', 'Exported users');
        $rows = (function () use ($request) {
            foreach ($this->filtered($request)->lazy(500) as $u) {
                yield [$u->name, $u->email, $u->mobile, $u->city, $u->state, $u->roles->pluck('name')->implode(', '), $u->is_active ? 'Active' : 'Suspended', $u->created_at->format('Y-m-d')];
            }
        })();

        return $exporter->download('users', $request->query('format', 'csv'), ['Name', 'Email', 'Mobile', 'City', 'State', 'Roles', 'Status', 'Joined'], $rows);
    }

    public function form(?User $user = null)
    {
        $user ??= new User;
        $this->guardTarget($user);

        return view('admin.users.form', [
            'user' => $user, 'roles' => Role::orderBy('name')->pluck('name'),
            'bookings' => $user->exists ? $user->bookings()->latest()->limit(10)->get() : collect(),
            'payments' => $user->exists && auth()->user()->can('payments.view') ? $user->payments()->latest()->limit(10)->get() : collect(),
            'activity' => $user->exists ? ActivityLog::where('user_id', $user->id)->latest()->limit(15)->get() : collect(),
        ]);
    }

    public function save(Request $request, ?User $user = null)
    {
        $user ??= new User;
        $this->guardTarget($user);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['nullable', 'required_without:mobile', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'mobile' => ['nullable', 'regex:/^[0-9]{10,15}$/', Rule::unique('users')->ignore($user->id)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8'],
            'city' => 'nullable|string|max:100', 'state' => 'nullable|string|max:100',
            'roles' => 'nullable|array', 'roles.*' => 'exists:roles,name',
        ]);

        $roles = $data['roles'] ?? [];
        unset($data['roles']);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        DB::transaction(function () use ($user, $data, $roles, $request) {
            $user->fill($data);
            // Only a super admin can grant or remove staff access.
            if (auth()->user()->hasRole('super-admin')) {
                if ($user->id === auth()->id() && ! in_array('super-admin', $roles, true)) {
                    abort(422, 'You cannot remove your own super admin role.');
                }
                $user->is_staff = $roles !== [];
            }
            $user->is_active = $user->id === auth()->id() || $request->boolean('is_active');
            $user->save();
            if (auth()->user()->hasRole('super-admin')) {
                $user->syncRoles($roles);
            }
        });
        Activity::log('user', "Saved user {$user->name}", $user);

        return redirect()->route('admin.users.edit', $user)->with('status', 'User saved.');
    }

    private function guardTarget(User $target): void
    {
        abort_if($target->exists && $target->is_staff && ! auth()->user()->hasRole('super-admin') && $target->id !== auth()->id(), 403, 'Only a super admin can manage staff accounts.');
    }

    public function roles()
    {
        abort_unless(auth()->user()->hasRole('super-admin'), 403);

        return view('admin.users.roles', ['roles' => Role::with('permissions')->orderBy('name')->get(), 'permissions' => Permission::orderBy('name')->pluck('name')]);
    }

    public function saveRoles(Request $request)
    {
        abort_unless(auth()->user()->hasRole('super-admin'), 403);
        $data = $request->validate(['new_role' => 'nullable|alpha_dash|max:40|unique:roles,name', 'permissions' => 'nullable|array', 'permissions.*' => 'array']);

        foreach (Role::where('name', '!=', 'super-admin')->get() as $role) {
            $role->syncPermissions(array_keys($data['permissions'][$role->id] ?? []));
        }
        if (! empty($data['new_role'])) {
            Role::create(['name' => strtolower($data['new_role']), 'guard_name' => 'web']);
        }
        Activity::log('roles', 'Updated role permissions');

        return back()->with('status', 'Roles saved.');
    }
}
