<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kumbh_registrations', function (Blueprint $table) {
            $table->string('arrival_mode', 20)->nullable();
            $table->string('arrival_point', 150)->nullable();
            $table->unsignedSmallInteger('senior_citizens')->default(0);
            $table->boolean('needs_wheelchair')->default(false);
            $table->string('language', 30)->nullable();
            $table->string('coordinator_name', 120)->nullable();
            $table->string('coordinator_phone', 20)->nullable();
        });

        Schema::create('community_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10)->index(); // image | video
            $table->string('title', 150);
            $table->string('caption', 500)->nullable();
            $table->string('path', 500);
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->string('reject_reason', 300)->nullable();
            $table->timestamp('approved_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_posts');
        Schema::table('kumbh_registrations', function (Blueprint $table) {
            $table->dropColumn(['arrival_mode', 'arrival_point', 'senior_citizens', 'needs_wheelchair', 'language', 'coordinator_name', 'coordinator_phone']);
        });
    }
};
