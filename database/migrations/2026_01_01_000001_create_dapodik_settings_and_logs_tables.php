<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dapodik_settings', function (Blueprint $table) {
            $table->id();
            $table->string('nama_aplikasi')->default('eRapor_SMA_Swasta');
            $table->string('base_url')->default('http://localhost:5774');
            $table->string('npsn', 20)->nullable();
            $table->text('token')->nullable();
            $table->string('semester_id', 10)->default('20261');
            $table->string('mode_koneksi', 30)->default('direct_local'); // direct_local, sync_bridge, simulasi
            $table->string('nama_yayasan')->nullable();
            $table->string('nama_kepsek')->nullable();
            $table->string('nip_kepsek', 40)->nullable();
            $table->string('kota_rapor', 100)->default('Jakarta');
            $table->date('tanggal_rapor')->nullable();
            $table->string('logo_sekolah_path')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('dapodik_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('endpoint', 80);
            $table->string('status', 20); // success, failed
            $table->unsignedInteger('records_processed')->default(0);
            $table->text('message')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dapodik_sync_logs');
        Schema::dropIfExists('dapodik_settings');
    }
};
