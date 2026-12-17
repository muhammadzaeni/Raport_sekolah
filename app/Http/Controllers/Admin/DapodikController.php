<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DapodikSetting;
use App\Models\DapodikSyncLog;
use App\Models\Sekolah;
use App\Services\DapodikSyncService;
use App\Services\PenilaianProgressService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class DapodikController extends Controller
{
    public function index(): View
    {
        return view('admin.dapodik.index', [
            'setting' => DapodikSetting::current(),
            'sekolah' => Sekolah::first(),
            'logs' => DapodikSyncLog::with('user')->latest()->limit(15)->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_aplikasi' => ['required', 'string', 'max:100'],
            'base_url' => ['required', 'url', 'max:255'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'token' => ['nullable', 'string', 'max:500'],
            'semester_id' => ['required', 'string', 'size:5'],
            'mode_koneksi' => ['required', 'in:direct_local,sync_bridge,simulasi'],
            'nama_kepsek' => ['nullable', 'string', 'max:150'],
            'nip_kepsek' => ['nullable', 'string', 'max:40'],
            'kota_rapor' => ['required', 'string', 'max:100'],
            'tanggal_rapor' => ['nullable', 'date'],
            'kop_sekolah' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'hapus_kop_sekolah' => ['nullable', 'boolean'],
        ]);

        $setting = DapodikSetting::current();

        // Jangan timpa token lama jika field dikosongkan
        if (blank($validated['token'] ?? null)) {
            unset($validated['token']);
        }

        unset($validated['kop_sekolah'], $validated['hapus_kop_sekolah']);

        if ($request->boolean('hapus_kop_sekolah') && $setting->kop_sekolah_path) {
            File::delete(public_path($setting->kop_sekolah_path));
            $validated['kop_sekolah_path'] = null;
        }

        if ($request->hasFile('kop_sekolah')) {
            if ($setting->kop_sekolah_path) {
                File::delete(public_path($setting->kop_sekolah_path));
            }
            $dir = public_path('uploads/kop');
            File::ensureDirectoryExists($dir);
            $file = $request->file('kop_sekolah');
            $filename = 'kop-sekolah-'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $validated['kop_sekolah_path'] = 'uploads/kop/'.$filename;
        }

        $setting->update($validated);

        if ($sekolah = Sekolah::first()) {
            $sekolah->update([
                'kepala_sekolah' => $validated['nama_kepsek'] ?? $sekolah->kepala_sekolah,
                'nip_kepsek' => $validated['nip_kepsek'] ?? $sekolah->nip_kepsek,
            ]);
        }

        return back()->with('success', 'Pengaturan koneksi Dapodik dan kop sekolah berhasil disimpan.');
    }

    public function testConnection(DapodikSyncService $service): RedirectResponse
    {
        $result = $service->testConnection();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function sync(Request $request, DapodikSyncService $service): RedirectResponse
    {
        $result = $service->syncAll($request->user()->id);

        if (($result['mode'] ?? null) === 'simulasi') {
            return back()->with('success', 'Sinkronisasi Mode Simulasi berhasil! Data contoh SMAS Manbaul Huda & akun guru/siswa telah dibuat.');
        }

        $failed = collect($result)
            ->filter(fn ($item) => is_array($item) && ($item['status'] ?? '') === 'failed');

        if ($failed->isNotEmpty()) {
            $errors = $failed->map(fn ($item, $key) => "{$key}: {$item['error']}")->implode(' | ');
            return back()->with('error', "Sebagian endpoint gagal ditarik: {$errors}");
        }

        return back()->with('success', 'Sinkronisasi lengkap dari Web Service Dapodik berhasil dijalankan.');
    }

    public function deadline(Request $request, PenilaianProgressService $progressService): View
    {
        $setting = DapodikSetting::current();

        return view('admin.deadline.index', [
            'setting' => $setting,
            'h5Warning' => $progressService->getH5WarningForUser($request->user(), $setting),
        ]);
    }

    public function updateDeadline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kota_rapor' => ['required', 'string', 'max:100'],
            'tanggal' => ['required', 'integer', 'between:1,31'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
        ]);

        $tanggal = (int) $validated['tanggal'];
        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];

        if (! checkdate($bulan, $tanggal, $tahun)) {
            return back()->withInput()->with('error', 'Kombinasi tanggal, bulan, dan tahun tidak valid.');
        }

        $date = Carbon::createFromDate($tahun, $bulan, $tanggal)->format('Y-m-d');
        DapodikSetting::current()->update([
            'kota_rapor' => trim($validated['kota_rapor']),
            'tanggal_rapor' => $date,
        ]);

        return back()->with('success', 'Alert batasan waktu & titi mangsa rapor berhasil disimpan.');
    }

    public function destroyDeadline(): RedirectResponse
    {
        DapodikSetting::current()->update([
            'tanggal_rapor' => null,
        ]);

        return back()->with('success', 'Alert batasan waktu berhasil dihapus.');
    }
}
