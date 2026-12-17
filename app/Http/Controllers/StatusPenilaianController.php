<?php

namespace App\Http\Controllers;

use App\Models\DapodikSetting;
use App\Models\Rombel;
use App\Services\PenilaianProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatusPenilaianController extends Controller
{
    public function index(Request $request, PenilaianProgressService $progressService): View
    {
        $user = $request->user();
        $setting = DapodikSetting::current();

        $tingkat = $request->string('tingkat')->toString();
        $rombelId = $request->integer('rombel_id');
        $statusFilter = $request->string('status')->toString();

        $isAdminOrKepsek = $user->hasRole(['admin', 'kepsek']);
        $isGuru = $user->hasRole('guru');
        $isWalas = $user->hasRole('walas');
        $gtkId = $user->gtk?->id;

        $allPembelajarans = collect();
        $guruPembelajarans = collect();
        $guruProgressAll = collect();
        $myGuruSummary = null;
        $walasProgress = collect();

        if ($isAdminOrKepsek) {
            $allForSummary = $progressService->queryPembelajaransWithProgress();
            $guruProgressAll = $progressService->getAllGuruProgress($allForSummary);
            $walasProgress = $progressService->getWalasProgress(null, $allForSummary);

            $filtered = $progressService->queryPembelajaransWithProgress(null, $tingkat, $rombelId);
            if ($statusFilter === 'lengkap') {
                $filtered = $filtered->where('is_complete', true)->values();
            } elseif ($statusFilter === 'belum') {
                $filtered = $filtered->where('is_complete', false)->values();
            }
            $allPembelajarans = $filtered;
        } else {
            if ($isGuru && $gtkId) {
                $guruPembelajarans = $progressService->queryPembelajaransWithProgress($gtkId, $tingkat, $rombelId);
                if ($statusFilter === 'lengkap') {
                    $guruPembelajarans = $guruPembelajarans->where('is_complete', true)->values();
                } elseif ($statusFilter === 'belum') {
                    $guruPembelajarans = $guruPembelajarans->where('is_complete', false)->values();
                }

                $allMyMapels = $progressService->queryPembelajaransWithProgress($gtkId);
                $myGuruSummary = $progressService->summarizeGuruProgress($allMyMapels);
            }

            if ($isWalas && $gtkId) {
                $walasProgress = $progressService->getWalasProgress($gtkId);
            }
        }

        return view('status_penilaian.index', [
            'setting' => $setting,
            'isAdminOrKepsek' => $isAdminOrKepsek,
            'isGuru' => $isGuru,
            'isWalas' => $isWalas,
            'allPembelajarans' => $allPembelajarans,
            'guruPembelajarans' => $guruPembelajarans,
            'guruProgressAll' => $guruProgressAll,
            'myGuruSummary' => $myGuruSummary,
            'walasProgress' => $walasProgress,
            'rombels' => Rombel::orderBy('tingkat_pendidikan_id')->orderBy('nama')->get(),
            'tingkat' => $tingkat,
            'rombelId' => $rombelId,
            'statusFilter' => $statusFilter,
            'h5Warning' => $progressService->getH5WarningForUser($user, $setting),
        ]);
    }
}
