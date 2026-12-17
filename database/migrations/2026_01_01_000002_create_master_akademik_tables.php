<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajarans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_semester', 10)->unique(); // Contoh: 20261
            $table->string('tahun_ajaran', 20); // Contoh: 2026/2027
            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('sekolahs', function (Blueprint $table) {
            $table->id();
            $table->string('sekolah_id', 64)->unique();
            $table->string('npsn', 20)->index();
            $table->string('nama');
            $table->string('nss', 30)->nullable();
            $table->string('status_sekolah', 30)->default('Swasta');
            $table->string('nama_yayasan')->nullable();
            $table->string('alamat_jalan')->nullable();
            $table->string('desa_kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kabupaten_kota')->nullable();
            $table->string('provinsi')->nullable();
            $table->string('kode_pos', 15)->nullable();
            $table->string('nomor_telepon', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('kepala_sekolah')->nullable();
            $table->string('nip_kepsek', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('gtks', function (Blueprint $table) {
            $table->id();
            $table->string('ptk_id', 64)->unique();
            $table->string('ptk_terdaftar_id', 64)->nullable();
            $table->string('nama');
            $table->string('nip', 30)->nullable();
            $table->string('nuptk', 30)->nullable();
            $table->string('nik', 30)->nullable();
            $table->string('jenis_kelamin', 5)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_ptk', 100)->nullable();
            $table->string('status_kepegawaian', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('rombels', function (Blueprint $table) {
            $table->id();
            $table->string('rombongan_belajar_id', 64)->unique();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->string('nama', 100);
            $table->string('tingkat_pendidikan_id', 10)->nullable(); // 10, 11, 12
            $table->string('fase', 5)->default('E'); // E untuk Kelas 10, F untuk Kelas 11-12
            $table->string('kurikulum', 120)->default('Kurikulum Merdeka');
            $table->string('ptk_id', 64)->nullable()->index();
            $table->foreignId('wali_kelas_gtk_id')->nullable()->constrained('gtks')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->string('peserta_didik_id', 64)->unique();
            $table->string('nisn', 20)->nullable()->index();
            $table->string('nipd', 30)->nullable();
            $table->string('nik', 30)->nullable();
            $table->string('nama');
            $table->string('jenis_kelamin', 5)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('agama', 40)->nullable();
            $table->text('alamat_jalan')->nullable();
            $table->string('nama_ayah')->nullable();
            $table->string('nama_ibu')->nullable();
            $table->string('nama_wali')->nullable();
            $table->string('no_telp_ortu', 30)->nullable();
            $table->string('sekolah_asal')->nullable();
            $table->string('foto_path')->nullable();
            $table->timestamps();
        });

        Schema::create('anggota_rombels', function (Blueprint $table) {
            $table->id();
            $table->string('anggota_rombel_id', 64)->unique();
            $table->foreignId('rombel_id')->constrained('rombels')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['rombel_id', 'siswa_id']);
        });

        Schema::create('mata_pelajarans', function (Blueprint $table) {
            $table->id();
            $table->string('mata_pelajaran_id', 64)->nullable()->unique();
            $table->string('kode', 30)->nullable();
            $table->string('nama');
            $table->string('kelompok', 50)->default('Umum'); // Umum, Pilihan, Muatan Lokal, Khas Yayasan
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('pembelajarans', function (Blueprint $table) {
            $table->id();
            $table->string('pembelajaran_id', 64)->unique();
            $table->foreignId('rombel_id')->constrained('rombels')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->foreignId('gtk_id')->nullable()->constrained('gtks')->nullOnDelete();
            $table->string('ptk_id_dapodik', 64)->nullable()->index();
            $table->string('nama_mapel_dapodik')->nullable();
            $table->unsignedTinyInteger('kkp')->default(75);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelajarans');
        Schema::dropIfExists('mata_pelajarans');
        Schema::dropIfExists('anggota_rombels');
        Schema::dropIfExists('siswas');
        Schema::dropIfExists('rombels');
        Schema::dropIfExists('gtks');
        Schema::dropIfExists('sekolahs');
        Schema::dropIfExists('tahun_ajarans');
    }
};
