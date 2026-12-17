<?php

use App\Http\Controllers\Admin\AkademikController;
use App\Http\Controllers\Admin\DapodikController;
use App\Http\Controllers\Admin\PenilaianSiswaController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guru\PenilaianController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Pembina\EkskulController;
use App\Http\Controllers\StatusPenilaianController;
use App\Http\Controllers\Walas\RaporController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin|kepsek|guru|walas')
        ->get('/status-penilaian', [StatusPenilaianController::class, 'index'])
        ->name('status-penilaian.index');

    // Modul Admin / Operator Sekolah
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dapodik', [DapodikController::class, 'index'])->name('dapodik.index');
        Route::post('/dapodik/settings', [DapodikController::class, 'updateSettings'])->name('dapodik.update');
        Route::post('/dapodik/test', [DapodikController::class, 'testConnection'])->name('dapodik.test');
        Route::post('/dapodik/sync', [DapodikController::class, 'sync'])->name('dapodik.sync');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/kepsek', [UserController::class, 'updateKepsek'])->name('users.kepsek');
        Route::post('/users/generate-dapodik', [UserController::class, 'generateFromDapodik'])->name('users.generate');
        Route::post('/users/{user}/gelar', [UserController::class, 'updateGelar'])->name('users.gelar');
        Route::post('/users/{user}/roles', [UserController::class, 'updateRoles'])->name('users.roles');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        Route::get('/akademik/rombel', [AkademikController::class, 'rombel'])->name('akademik.rombel');
        Route::post('/akademik/rombel/{rombel}/anggota', [AkademikController::class, 'addAnggotaRombel'])->name('akademik.rombel.anggota.add');
        Route::post('/akademik/rombel/anggota/{anggotaRombel}/move', [AkademikController::class, 'moveAnggotaRombel'])->name('akademik.rombel.anggota.move');
        Route::delete('/akademik/rombel/anggota/{anggotaRombel}', [AkademikController::class, 'removeAnggotaRombel'])->name('akademik.rombel.anggota.remove');
        Route::get('/akademik/pembelajaran', [AkademikController::class, 'pembelajaran'])->name('akademik.pembelajaran');
        Route::post('/akademik/pembelajaran', [AkademikController::class, 'storePembelajaran'])->name('akademik.pembelajaran.store');
        Route::delete('/akademik/pembelajaran/{pembelajaran}', [AkademikController::class, 'destroyPembelajaran'])->name('akademik.pembelajaran.destroy');
        Route::post('/akademik/mapel-yayasan', [AkademikController::class, 'storeMapelYayasan'])->name('akademik.mapel-yayasan');
        Route::get('/akademik/mapping-rapor', [AkademikController::class, 'mappingRapor'])->name('akademik.mapping-rapor');
        Route::post('/akademik/mapping-rapor', [AkademikController::class, 'saveMappingRapor'])->name('akademik.mapping-rapor.save');
        Route::get('/akademik/siswa', [AkademikController::class, 'siswa'])->name('akademik.siswa');
        Route::post('/akademik/siswa/manual', [AkademikController::class, 'storeManualSiswa'])->name('akademik.siswa.store-manual');
        Route::delete('/akademik/siswa/{siswa}', [AkademikController::class, 'destroySiswa'])->name('akademik.siswa.destroy');

        Route::get('/penilaian-siswa', [PenilaianSiswaController::class, 'index'])->name('penilaian.index');
        Route::post('/penilaian-siswa/{anggotaRombel}/save', [PenilaianSiswaController::class, 'save'])->name('penilaian.save');
        Route::get('/batas-waktu', [DapodikController::class, 'deadline'])->name('deadline.index');
        Route::post('/batas-waktu', [DapodikController::class, 'updateDeadline'])->name('deadline.update');
        Route::delete('/batas-waktu', [DapodikController::class, 'destroyDeadline'])->name('deadline.destroy');
    });

    // Modul Guru Mata Pelajaran
    Route::middleware('role:admin|kepsek|guru')->prefix('guru')->name('guru.')->group(function () {
        Route::get('/tp', [PenilaianController::class, 'tpIndex'])->name('tp.index');
        Route::post('/tp', [PenilaianController::class, 'tpStoreBulk'])->name('tp.store');
        Route::get('/tp/template', [PenilaianController::class, 'downloadTpTemplate'])->name('tp.template');
        Route::post('/tp/import', [PenilaianController::class, 'importTp'])->name('tp.import');

        Route::get('/penilaian', [PenilaianController::class, 'index'])->name('penilaian.index');
        Route::get('/penilaian/{pembelajaran}', [PenilaianController::class, 'show'])->name('penilaian.show');
        Route::get('/penilaian/{pembelajaran}/template', [PenilaianController::class, 'downloadNilaiTemplate'])->name('penilaian.template');
        Route::post('/penilaian/{pembelajaran}/import', [PenilaianController::class, 'importNilai'])->name('penilaian.import');
        Route::post('/penilaian/{pembelajaran}/tp', [PenilaianController::class, 'storeTp'])->name('penilaian.tp.store');
        Route::delete('/penilaian/tp/{tp}', [PenilaianController::class, 'destroyTp'])->name('penilaian.tp.destroy');
        Route::post('/penilaian/{pembelajaran}/nilai', [PenilaianController::class, 'saveNilai'])->name('penilaian.save');
    });

    // Modul Cetak & Laporan (khusus Admin / Kepsek - baca & cetak hasil penilaian)
    Route::middleware('role:admin|kepsek')->prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/raport', [LaporanController::class, 'raport'])->name('raport.index');
        Route::get('/leger', [LaporanController::class, 'leger'])->name('leger.index');
        Route::get('/leger/{rombel}/cetak', [LaporanController::class, 'cetakLeger'])->name('leger.cetak');
        Route::get('/ranking', [LaporanController::class, 'ranking'])->name('ranking.index');
        Route::get('/ranking/{rombel}/cetak', [LaporanController::class, 'cetakRanking'])->name('ranking.cetak');
        Route::get('/biodata', [LaporanController::class, 'biodata'])->name('biodata.index');
        Route::get('/biodata/siswa/{anggotaRombel}/cetak', [LaporanController::class, 'cetakBiodataSiswa'])->name('biodata.cetak-siswa');
        Route::get('/biodata/kelas/{rombel}/cetak', [LaporanController::class, 'cetakBiodataKelas'])->name('biodata.cetak-kelas');
    });

    // Modul Wali Kelas & Cetak Rapor (cetak juga bisa diakses siswa pemilik rapor)
    Route::middleware('role:admin|kepsek|walas')->prefix('walas')->name('walas.')->group(function () {
        Route::get('/identitas', [RaporController::class, 'identitas'])->name('identitas.index');
        Route::post('/identitas/{rombel}/save', [RaporController::class, 'saveIdentitas'])->name('identitas.save');

        Route::get('/absensi', [RaporController::class, 'absensi'])->name('absensi.index');
        Route::post('/absensi/{rombel}/save', [RaporController::class, 'saveAbsensi'])->name('absensi.save');
        Route::get('/absensi/{rombel}/template', [RaporController::class, 'downloadAbsensiTemplate'])->name('absensi.template');
        Route::post('/absensi/{rombel}/import', [RaporController::class, 'importAbsensi'])->name('absensi.import');

        Route::get('/catatan', [RaporController::class, 'catatan'])->name('catatan.index');
        Route::post('/catatan/{rombel}/save', [RaporController::class, 'saveCatatanOnly'])->name('catatan.save');
        Route::get('/catatan/{rombel}/template', [RaporController::class, 'downloadCatatanTemplate'])->name('catatan.template');
        Route::post('/catatan/{rombel}/import', [RaporController::class, 'importCatatan'])->name('catatan.import');

        Route::get('/rapor', [RaporController::class, 'index'])->name('rapor.index');
        Route::post('/rapor/{rombel}/save', [RaporController::class, 'saveCatatan'])->name('rapor.save');
        Route::get('/rapor/kelas/{rombel}/cetak', [RaporController::class, 'cetakKelas'])->name('rapor.cetak-kelas');
        Route::get('/rapor/kelas/{rombel}/cetak-full', [RaporController::class, 'cetakFullKelas'])->name('rapor.cetak-full-kelas');
        Route::get('/rapor/kelas/{rombel}/ranking', [RaporController::class, 'cetakRanking'])->name('rapor.cetak-ranking');
        Route::get('/rapor/kelas/{rombel}/biodata', [RaporController::class, 'cetakBiodataKelas'])->name('rapor.cetak-biodata-kelas');
        Route::get('/rapor/siswa/{anggotaRombel}/biodata', [RaporController::class, 'cetakBiodataSiswa'])->name('rapor.cetak-biodata-siswa');
    });

    Route::middleware('role:admin|kepsek|walas|siswa')
        ->get('/walas/rapor/{anggotaRombel}/cetak', [RaporController::class, 'cetak'])
        ->name('walas.rapor.cetak');
    Route::middleware('role:admin|kepsek|walas|siswa')
        ->get('/walas/rapor/{anggotaRombel}/cetak-full', [RaporController::class, 'cetakFull'])
        ->name('walas.rapor.cetak-full');

    // Modul Pembina Ekstrakurikuler
    Route::middleware('role:admin|kepsek|pembina')->prefix('pembina')->name('pembina.')->group(function () {
        Route::get('/ekskul', [EkskulController::class, 'index'])->name('ekskul.index');
        Route::post('/ekskul', [EkskulController::class, 'storeEkskul'])->name('ekskul.store');
        Route::post('/ekskul/nilai', [EkskulController::class, 'saveNilai'])->name('ekskul.save');
    });
});
