<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('device')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('mac_address', 17)->nullable();
            $table->timestamp('login_time')->nullable();
            $table->timestamp('logout_time')->nullable();
            $table->string('duration')->nullable();
            $table->enum('status', ['Online', 'Offline', 'Idle'])->default('Online');
            $table->string('provinsi')->nullable();
            $table->string('kabupaten')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            
            // Index untuk performa query
            $table->index('created_at');
            $table->index('status');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};