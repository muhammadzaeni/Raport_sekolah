<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rombels') && ! Schema::hasColumn('rombels', 'jenis_rombel')) {
            Schema::table('rombels', function (Blueprint $table) {
                $table->string('jenis_rombel', 30)->default('reguler')->after('kurikulum');
            });
        }

        if (Schema::hasTable('ekstrakurikulers') && ! Schema::hasColumn('ekstrakurikulers', 'rombongan_belajar_id')) {
            Schema::table('ekstrakurikulers', function (Blueprint $table) {
                $table->string('rombongan_belajar_id', 100)->nullable()->after('id');
            });
        }

        if (Schema::hasTable('sekolahs')) {
            DB::table('sekolahs')->update([
                'alamat_jalan' => 'Jl.Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841',
                'desa_kelurahan' => 'Sirnasari',
                'kecamatan' => 'Tanjungsari',
                'kabupaten_kota' => 'Kab. Bogor',
                'kode_pos' => '16841',
                'email' => 'smamanbaulhuda17@gmail.com',
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rombels') && Schema::hasColumn('rombels', 'jenis_rombel')) {
            Schema::table('rombels', function (Blueprint $table) {
                $table->dropColumn('jenis_rombel');
            });
        }

        if (Schema::hasTable('ekstrakurikulers') && Schema::hasColumn('ekstrakurikulers', 'rombongan_belajar_id')) {
            Schema::table('ekstrakurikulers', function (Blueprint $table) {
                $table->dropColumn('rombongan_belajar_id');
            });
        }
    }
};
