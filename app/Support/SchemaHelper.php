<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SchemaHelper
{
    protected static bool $gelarChecked = false;

    public static function ensureGelarColumns(): void
    {
        if (self::$gelarChecked) {
            return;
        }
        self::$gelarChecked = true;

        try {
            if (Schema::hasTable('gtks') && ! Schema::hasColumn('gtks', 'gelar_depan')) {
                Schema::table('gtks', function (Blueprint $table) {
                    $table->string('gelar_depan', 50)->nullable()->after('nama');
                    $table->string('gelar_belakang', 100)->nullable()->after('gelar_depan');
                });
            }

            if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'gelar_depan')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('gelar_depan', 50)->nullable()->after('name');
                    $table->string('gelar_belakang', 100)->nullable()->after('gelar_depan');
                });
            }

            if (Schema::hasTable('dapodik_settings') && ! Schema::hasColumn('dapodik_settings', 'gelar_depan_kepsek')) {
                Schema::table('dapodik_settings', function (Blueprint $table) {
                    $table->string('gelar_depan_kepsek', 50)->nullable()->after('nama_kepsek');
                    $table->string('gelar_belakang_kepsek', 100)->nullable()->after('gelar_depan_kepsek');
                });
            }
        } catch (\Throwable) {
            // Abaikan saat database belum siap (mis. instalasi awal)
        }
    }
}
