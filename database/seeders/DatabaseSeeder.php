<?php

namespace Database\Seeders;

use App\Models\DapodikSetting;
use App\Models\Role;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug' => 'admin', 'name' => 'Operator / Admin', 'description' => 'Mengelola koneksi Dapodik, user, dan referensi akademik'],
            ['slug' => 'kepsek', 'name' => 'Kepala Sekolah / Waka', 'description' => 'Monitoring penilaian dan rekap rapor'],
            ['slug' => 'guru', 'name' => 'Guru Mata Pelajaran', 'description' => 'Mengelola TP dan input nilai rapor'],
            ['slug' => 'walas', 'name' => 'Wali Kelas', 'description' => 'Mengelola absensi, catatan, ekskul, dan cetak rapor'],
            ['slug' => 'bk', 'name' => 'Guru BK', 'description' => 'Bimbingan dan konseling peserta didik'],
            ['slug' => 'pembina', 'name' => 'Pembina Ekstrakurikuler', 'description' => 'Penilaian kegiatan ekstrakurikuler'],
            ['slug' => 'siswa', 'name' => 'Siswa / Orang Tua', 'description' => 'Melihat rapor digital'],
        ];

        foreach ($roles as $r) {
            Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        TahunAjaran::firstOrCreate(
            ['kode_semester' => '20261'],
            [
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Ganjil',
                'is_active' => true,
            ]
        );

        DapodikSetting::firstOrCreate([], [
            'nama_aplikasi' => 'eRapor_SMA_Swasta',
            'base_url' => env('DAPODIK_BASE_URL', 'http://localhost:5774'),
            'npsn' => env('DAPODIK_NPSN', ''),
            'semester_id' => '20261',
            'mode_koneksi' => 'simulasi',
            'kota_rapor' => 'Jakarta',
        ]);

        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Operator Sekolah',
                'email' => 'admin@sekolah.sch.id',
                'password' => Hash::make('admin123'),
                'is_active' => true,
            ]
        );
        $admin->syncRoleSlugs(['admin']);

        $kepsek = User::firstOrCreate(
            ['username' => 'kepsek'],
            [
                'name' => 'Kepala Sekolah',
                'email' => 'kepsek@sekolah.sch.id',
                'password' => Hash::make('kepsek123'),
                'is_active' => true,
            ]
        );
        $kepsek->syncRoleSlugs(['kepsek']);
    }
}
