<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_packages', function (Blueprint $table) {
            $table->unsignedSmallInteger('min_members')->default(1);
        });
        Schema::create('service_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->decimal('price', 12, 2);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('whatsapp', 20)->nullable();
            $table->string('gender', 10)->nullable();
            $table->json('addons')->nullable();
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['whatsapp', 'gender', 'addons', 'tax_rate', 'tax_amount']));
        Schema::dropIfExists('service_addons');
        Schema::table('service_packages', fn (Blueprint $table) => $table->dropColumn('min_members'));
    }
};
