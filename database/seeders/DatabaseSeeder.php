<?php

namespace Database\Seeders;

use App\Admin\Registry;
use App\Models as M;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Structure only: roles, admin, settings, menus, templates and editable starter pages. Safe to re-run. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->roles();
        $this->admin();
        $this->localAdmin();
        $this->call([ContentSeeder::class, KumbhSeeder::class]);
    }

    private function roles(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $names = ['bookings.view', 'bookings.manage', 'payments.view', 'payments.manage', 'settings.manage', 'users.manage', 'reports.view', 'analytics.view'];
        foreach (array_keys(Registry::RESOURCES) as $key) {
            $names[] = "{$key}.view";
            $names[] = "{$key}.manage";
        }
        foreach ($names as $name) {
            Permission::findOrCreate($name);
        }

        $for = fn (array $keys) => collect($names)->filter(fn ($n) => in_array(Str::before($n, '.'), $keys, true))->values()->all();
        $content = ['temples', 'deities', 'temple-categories', 'pujas', 'chadhava', 'kumbh-seva', 'service-categories', 'home-sections', 'banners', 'pages', 'menus', 'darshans', 'articles', 'yatra', 'gallery', 'testimonials', 'faqs', 'events', 'kumbh-dates', 'kumbh-updates', 'announcements', 'seo', 'redirects', 'community-posts', 'translations'];
        $roles = [
            'super-admin' => [],
            'admin' => collect($names)->reject(fn ($n) => $n === 'settings.manage')->values()->all(),
            'content-editor' => $for($content),
            'support' => [...$for(['enquiries', 'kumbh-registrations', 'newsletter']), 'bookings.view', 'bookings.manage', 'event-registrations.view'],
            'finance' => [...$for(['payments', 'donations', 'campaigns', 'reports']), 'bookings.view'],
            'priest' => ['bookings.view', 'bookings.manage'],
        ];
        foreach ($roles as $name => $permissions) {
            $role = Role::findOrCreate($name);
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions);
            }
        }
    }

    /** Easy sign in for development. Only on a developer machine; anywhere else this password would hand over the site. */
    private function localAdmin(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        $user = M\User::firstOrNew(['email' => 'admin@gmail.com']);
        if ($user->exists) {
            return;
        }
        $user->fill(['name' => 'Admin', 'password' => 'password'])->forceFill(['is_staff' => true, 'is_active' => true, 'email_verified_at' => now()])->save();
        $user->assignRole('super-admin');
    }

    private function admin(): void
    {
        if (M\User::where('is_staff', true)->exists()) {
            return;
        }
        $email = env('ADMIN_EMAIL', 'admin@sanatanmandirfoundation.com');
        $password = env('ADMIN_PASSWORD') ?: Str::password(16, symbols: false);
        $user = M\User::create(['name' => 'Super Admin', 'email' => $email, 'password' => $password]);
        $user->forceFill(['is_staff' => true, 'email_verified_at' => now()])->save();
        $user->assignRole('super-admin');
        $this->command?->warn("Admin login: {$email}".(env('ADMIN_PASSWORD') ? ' (password from ADMIN_PASSWORD)' : " / {$password}  <- shown once, change it after login"));
    }
}
