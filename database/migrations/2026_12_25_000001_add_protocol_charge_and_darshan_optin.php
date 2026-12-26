<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kumbh_registrations', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->default(0)->after('needs_protocol');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('darshan_opted_in_at')->nullable();
            // Devotees who sign up with a mobile OTP have no email.
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('kumbh_registrations', fn (Blueprint $table) => $table->dropColumn('amount'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('darshan_opted_in_at'));
    }
};
