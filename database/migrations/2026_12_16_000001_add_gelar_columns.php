<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gtks')) {
            Schema::table('gtks', function (Blueprint $table) {
                if (! Schema::hasColumn('gtks', 'gelar_depan')) {
                    $table->string('gelar_depan', 50)->nullable()->after('nama');
                }
                if (! Schema::hasColumn('gtks', 'gelar_belakang')) {
                    $table->string('gelar_belakang', 100)->nullable()->after('gelar_depan');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'gelar_depan')) {
                    $table->string('gelar_depan', 50)->nullable()->after('name');
                }
                if (! Schema::hasColumn('users', 'gelar_belakang')) {
                    $table->string('gelar_belakang', 100)->nullable()->after('gelar_depan');
                }
            });
        }

        if (Schema::hasTable('dapodik_settings')) {
            Schema::table('dapodik_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('dapodik_settings', 'gelar_depan_kepsek')) {
                    $table->string('gelar_depan_kepsek', 50)->nullable()->after('nama_kepsek');
                }
                if (! Schema::hasColumn('dapodik_settings', 'gelar_belakang_kepsek')) {
                    $table->string('gelar_belakang_kepsek', 100)->nullable()->after('gelar_depan_kepsek');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gtks')) {
            Schema::table('gtks', function (Blueprint $table) {
                $cols = array_filter(['gelar_depan', 'gelar_belakang'], fn ($c) => Schema::hasColumn('gtks', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_filter(['gelar_depan', 'gelar_belakang'], fn ($c) => Schema::hasColumn('users', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('dapodik_settings')) {
            Schema::table('dapodik_settings', function (Blueprint $table) {
                $cols = array_filter(['gelar_depan_kepsek', 'gelar_belakang_kepsek'], fn ($c) => Schema::hasColumn('dapodik_settings', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
