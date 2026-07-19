<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('bandwidth_logs', function (Blueprint $table) {
            $table->id();
            $table->date('log_date');
            $table->tinyInteger('log_hour');
            $table->integer('download_bytes')->default(0);
            $table->integer('upload_bytes')->default(0);
            $table->integer('active_users')->default(0);
            $table->timestamps();
            $table->unique(['log_date', 'log_hour']);
        });
    }
    public function down(): void { Schema::dropIfExists('bandwidth_logs'); }
};