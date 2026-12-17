<?php

namespace App\Http\Controllers;

use App\Models\AnggotaRombel;
use App\Models\DapodikSetting;
use App\Models\DapodikSyncLog;
use App\Models\Gtk;
use App\Models\Rombel;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\PenilaianProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PenilaianProgressService $progressService): View
    {
        $user = $request->user();
        $tahunAjaran = TahunAjaran::active();
        $setting = DapodikSetting::current();
        $sekolah = Sekolah::first();

        $allPembelajarans = $progressService->queryPembelajaransWithProgress();
        $schoolSummary = $progressService->summarizeGuruProgress($allPembelajarans);

        $myPembelajarans = collect();
        $myGuruSummary = null;
        $myWalasProgress = collect();

        if ($user->gtk) {
            if ($user->hasRole('guru')) {
                $myPembelajarans = $allPembelajarans->where('gtk_id', $user->gtk->id)->values();
                $myGuruSummary = $progressService->summarizeGuruProgress($myPembelajarans);
            }

            if ($user->hasRole('walas')) {
                $myWalasProgress = $progressService->getWalasProgress($user->gtk->id, $allPembelajarans);
            }
        }

        $mySiswaRombel = null;
        if ($user->siswa) {
            $mySiswaRombel = AnggotaRombel::with(['rombel', 'nilais.pembelajaran.mataPelajaran'])
                ->where('siswa_id', $user->siswa->id)
                ->latest('id')
                ->first();
        }

        return view('dashboard', [
            'tahunAjaran' => $tahunAjaran,
            'setting' => $setting,
            'sekolah' => $sekolah,
            'stats' => [
                'gtk' => Gtk::count(),
                'siswa' => Siswa::count(),
                'rombel' => Rombel::reguler()->count(),
                'pembelajaran' => $allPembelajarans->count(),
                'progres_nilai' => $schoolSummary['persen'],
            ],
            'syncLogs' => $user->hasRole('admin')
                ? DapodikSyncLog::with('user')->latest()->limit(5)->get()
                : collect(),
            'myPembelajarans' => $myPembelajarans,
            'myGuruSummary' => $myGuruSummary,
            'myWalasProgress' => $myWalasProgress,
            'mySiswaRombel' => $mySiswaRombel,
        ]);
    }
}
