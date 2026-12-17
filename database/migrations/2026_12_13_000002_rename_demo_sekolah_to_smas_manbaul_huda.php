<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sekolahs')) {
            DB::table('sekolahs')
                ->where('nama', 'like', '%Harapan Nusantara%')
                ->update([
                    'nama' => 'SMAS Manbaul Huda',
                    'nama_yayasan' => null,
                ]);
        }
    }

    public function down(): void
    {
        //
    }
};
