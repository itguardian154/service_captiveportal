<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Native column modification (Laravel 11+ supports this out of the box)
            if (Schema::hasColumn('users', 'email')) {
                $table->string('email')->nullable()->change();
            }
            if (Schema::hasColumn('users', 'password')) {
                $table->string('password')->nullable()->change();
            }

            // Add columns if they do not exist
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'otp')) {
                $table->string('otp')->nullable()->after('password');
            }
            if (!Schema::hasColumn('users', 'is_verified')) {
                $table->boolean('is_verified')->default(0)->after('otp');
            }
            if (!Schema::hasColumn('users', 'device')) {
                $table->string('device')->nullable()->after('is_verified');
            }
            if (!Schema::hasColumn('users', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('device');
            }
            if (!Schema::hasColumn('users', 'mac_address')) {
                $table->string('mac_address', 17)->nullable()->after('ip_address');
            }
            if (!Schema::hasColumn('users', 'provinsi')) {
                $table->string('provinsi')->nullable()->after('mac_address');
            }
            if (!Schema::hasColumn('users', 'kabupaten')) {
                $table->string('kabupaten')->nullable()->after('provinsi');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Optional: Revert changes
        });
    }
};
