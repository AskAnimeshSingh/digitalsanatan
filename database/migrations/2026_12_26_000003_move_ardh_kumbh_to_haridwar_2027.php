<?php

use App\Support\PageCache;
use Database\Seeders\ContentSeeder;
use Database\Seeders\KumbhSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Updates the content of an existing install: Ardh Kumbh moves to Haridwar 2027, Puja and Chadhava
 * are hidden (switched off, not deleted) and Devotee Reels is added. Fresh installs get all of this
 * from the seeders, so an empty database is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('settings')->where('key', 'kumbh.hero_title')->exists()) {
            return;
        }

        foreach (ContentSeeder::kumbhSettings() as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        }
        DB::table('settings')->where('key', 'kumbh.hero_image')->where('value', 'images/photos/sangam.webp')->update(['value' => 'images/photos/aarti.webp']);

        $this->menus();
        $this->sectionsAndBanners();
        $this->wording();

        DB::table('temples')->where('city', 'Prayagraj')->update(['in_kumbh' => false]);
        (new KumbhSeeder)->run();
        $this->permissions();

        Cache::forget('settings');
        Cache::forget('layout.menus');
        PageCache::flush();
    }

    public function down(): void
    {
        // Content changes are edited back from the admin panel.
    }

    private function menus(): void
    {
        DB::table('menu_items')->whereIn('url', ['/pujas', '/chadhava'])->update(['is_active' => false]);
        DB::table('menu_items')->where('url', '/ardh-kumbh-2028')->update(['url' => '/ardh-kumbh-2027', 'label' => 'ARDH KUMBH 2027']);
        $kumbh = DB::table('menu_items')->where('location', 'header')->where('url', '/ardh-kumbh-2027')->first();
        if (! DB::table('menu_items')->where('url', '/reels')->exists()) {
            DB::table('menu_items')->insert(['location' => 'header', 'label' => 'Reels', 'url' => '/reels', 'sort_order' => max(0, ($kumbh->sort_order ?? 70) - 5), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function sectionsAndBanners(): void
    {
        DB::table('home_sections')->whereIn('type', ['pujas', 'chadhava'])->update(['is_active' => false]);
        DB::table('home_sections')->where('type', 'kumbh')->update(['heading' => 'Ardh Kumbh 2027, Haridwar', 'subheading' => 'Prepare for the holy gathering on the banks of the Ganga']);
        DB::table('home_sections')->where('button_url', '/ardh-kumbh-2028')->update(['button_url' => '/ardh-kumbh-2027']);
        if (! DB::table('home_sections')->where('type', 'reels')->exists()) {
            $after = DB::table('home_sections')->where('type', 'darshan')->value('sort_order') ?? 80;
            DB::table('home_sections')->insert(['type' => 'reels', 'heading' => 'Devotee Reels', 'subheading' => 'Moments shared by devotees', 'sort_order' => $after + 5, 'item_limit' => 8, 'created_at' => now(), 'updated_at' => now()]);
        }

        DB::table('banners')->where('button_url', '/pujas')->update(['is_active' => false]);
        DB::table('banners')->where('button_url', '/ardh-kumbh-2028')->update([
            'title' => 'Ardh Kumbh 2027, Haridwar', 'subtitle' => 'Protocol assistance, registration and visitor guidance for the pilgrimage on the banks of the Ganga.',
            'image' => 'images/photos/aarti.webp', 'mobile_image' => 'images/photos/aarti-mobile.webp', 'button_url' => '/ardh-kumbh-2027', 'sort_order' => 0,
        ]);
    }

    private function wording(): void
    {
        DB::table('faqs')->where('question', 'Where is Ardh Kumbh 2028?')->update([
            'question' => 'Where is Ardh Kumbh 2027?',
            'answer' => 'At Haridwar, Uttarakhand, on the banks of the Ganga. Bathing dates are published here once verified against official notifications.',
        ]);
        foreach (['pages' => ['body'], 'notification_templates' => ['subject', 'email_body', 'sms_body']] as $table => $columns) {
            foreach ($columns as $column) {
                DB::table($table)->where($column, 'like', '%Ardh Kumbh 2028%')->update([$column => DB::raw("REPLACE({$column}, 'Ardh Kumbh 2028', 'Ardh Kumbh 2027')")]);
            }
        }
        DB::table('seo_metadata')->where('path', '/ardh-kumbh-2028')->update(['path' => '/ardh-kumbh-2027']);
        DB::table('services')->where('slug', 'sangam-sankalp-seva')->update(['slug' => 'ganga-sankalp-seva', 'title' => 'Ganga Sankalp Seva', 'temple_id' => null, 'image' => 'images/photos/aarti.webp']);
    }

    private function permissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $names = [Permission::findOrCreate('community-posts.view')->name, Permission::findOrCreate('community-posts.manage')->name];
        foreach (Role::whereIn('name', ['admin', 'content-editor'])->get() as $role) {
            $role->givePermissionTo($names);
        }
    }
};
