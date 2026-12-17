<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tujuan_pembelajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelajaran_id')->constrained('pembelajarans')->cascadeOnDelete();
            $table->string('kode_tp', 30)->nullable();
            $table->text('deskripsi');
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelajaran_id')->constrained('pembelajarans')->cascadeOnDelete();
            $table->foreignId('anggota_rombel_id')->constrained('anggota_rombels')->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai_akhir')->nullable();
            $table->json('tp_tercapai')->nullable();
            $table->json('tp_perlu_bimbingan')->nullable();
            $table->text('deskripsi_tercapai')->nullable();
            $table->text('deskripsi_bimbingan')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->unique(['pembelajaran_id', 'anggota_rombel_id']);
        });

        Schema::create('catatan_walas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_rombel_id')->unique()->constrained('anggota_rombels')->cascadeOnDelete();
            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);
            $table->unsignedSmallInteger('tanpa_keterangan')->default(0);
            $table->text('catatan')->nullable();
            $table->string('status_naik_kelas', 40)->default('Belum Ditentukan');
            $table->timestamps();
        });

        Schema::create('ekstrakurikulers', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('pembina_gtk_id')->nullable()->constrained('gtks')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('nilai_ekskuls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ekstrakurikuler_id')->constrained('ekstrakurikulers')->cascadeOnDelete();
            $table->foreignId('anggota_rombel_id')->constrained('anggota_rombels')->cascadeOnDelete();
            $table->string('predikat', 30)->default('Baik');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['ekstrakurikuler_id', 'anggota_rombel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_ekskuls');
        Schema::dropIfExists('ekstrakurikulers');
        Schema::dropIfExists('catatan_walas');
        Schema::dropIfExists('nilais');
        Schema::dropIfExists('tujuan_pembelajarans');
    }
};
