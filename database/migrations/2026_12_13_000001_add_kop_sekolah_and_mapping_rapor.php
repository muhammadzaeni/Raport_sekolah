<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dapodik_settings') && ! Schema::hasColumn('dapodik_settings', 'kop_sekolah_path')) {
            Schema::table('dapodik_settings', function (Blueprint $table) {
                $table->string('kop_sekolah_path')->nullable()->after('logo_sekolah_path');
            });
        }

        if (! Schema::hasTable('mapping_rapors')) {
            Schema::create('mapping_rapors', function (Blueprint $table) {
                $table->id();
                $table->string('tingkat_pendidikan_id', 10);
                $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
                $table->string('nama_mapel', 150);
                $table->string('nama_lokal', 150)->nullable();
                $table->string('kelompok', 60)->default('Mata Pelajaran Wajib');
                $table->unsignedInteger('nomor_urut')->default(1);
                $table->timestamps();

                $table->unique(['tingkat_pendidikan_id', 'mata_pelajaran_id'], 'mapping_rapor_tingkat_mapel_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mapping_rapors');

        if (Schema::hasTable('dapodik_settings') && Schema::hasColumn('dapodik_settings', 'kop_sekolah_path')) {
            Schema::table('dapodik_settings', function (Blueprint $table) {
                $table->dropColumn('kop_sekolah_path');
            });
        }
    }
};
