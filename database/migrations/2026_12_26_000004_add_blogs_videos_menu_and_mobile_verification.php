<?php

use App\Support\PageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('mobile_verified_at')->nullable()->after('mobile'));

        Schema::table('community_posts', function (Blueprint $table) {
            $table->longText('body')->nullable()->after('caption');
            $table->string('path', 500)->nullable()->change();
        });

        // Existing installs only; a fresh one gets these from the seeder.
        if (! DB::table('menu_items')->exists()) {
            return;
        }
        DB::table('menu_items')->where('url', '/reels')->update(['url' => '/videos', 'label' => 'Videos']);
        DB::table('home_sections')->where('type', 'reels')->update(['heading' => 'Videos', 'subheading' => 'Watch and share your moments']);
        if (! DB::table('menu_items')->where('url', '/blogs')->exists()) {
            DB::table('menu_items')->insert(['location' => 'footer_1', 'label' => 'Blogs', 'url' => '/blogs', 'sort_order' => 65, 'created_at' => now(), 'updated_at' => now()]);
        }
        PageCache::flush();
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('mobile_verified_at'));
        Schema::table('community_posts', fn (Blueprint $table) => $table->dropColumn('body'));
    }
};
