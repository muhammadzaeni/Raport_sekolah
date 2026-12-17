<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('siswas') && ! Schema::hasColumn('siswas', 'pekerjaan_ortu')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->string('pekerjaan_ortu', 150)->nullable()->after('nama_wali');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'pekerjaan_ortu')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->dropColumn('pekerjaan_ortu');
            });
        }
    }
};
