<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5);
            $table->char('hash', 40);
            $table->text('source');
            $table->text('value')->nullable();
            $table->boolean('is_done')->default(false)->index();
            $table->boolean('is_manual')->default(false);
            $table->timestamps();
            $table->unique(['locale', 'hash']);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $names = [Permission::findOrCreate('translations.view')->name, Permission::findOrCreate('translations.manage')->name];
        foreach (Role::whereIn('name', ['admin', 'content-editor'])->get() as $role) {
            $role->givePermissionTo($names);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
