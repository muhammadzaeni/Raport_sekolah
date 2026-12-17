<?php

namespace App\Http\Controllers;

use App\Models\AnggotaRombel;
use App\Models\DapodikSetting;
use App\Models\Rombel;
use App\Models\Sekolah;
use App\Services\RaporDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function raport(Request $request): View
    {
        [$rombels, $selectedRombel] = $this->resolveRombels($request);

        $rows = collect();
        $totalMapel = 0;

        if ($selectedRombel) {
            $selectedRombel->load([
                'waliKelas',
                'tahunAjaran',
                'pembelajarans',
                'anggotaRombels' => fn ($q) => $q->with([
                    'siswa',
                    'catatanWalas',
                    'nilais' => fn ($n) => $n->whereNotNull('nilai_akhir'),
                ]),
            ]);

            $totalMapel = $selectedRombel->pembelajarans->count();
            $rows = $selectedRombel->anggotaRombels
                ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
                ->values();
        }

        return view('laporan.raport', [
            'rombels' => $rombels,
            'selectedRombel' => $selectedRombel,
            'rows' => $rows,
            'totalMapel' => $totalMapel,
        ]);
    }

    public function leger(Request $request, RaporDataService $raporData): View
    {
        [$rombels, $selectedRombel] = $this->resolveRombels($request);
        $data = $selectedRombel ? $raporData->buildLegerAndRanking($selectedRombel) : null;

        return view('laporan.leger', [
            'rombels' => $rombels,
            'selectedRombel' => $selectedRombel,
            'data' => $data,
        ]);
    }

    public function cetakLeger(Rombel $rombel, RaporDataService $raporData): View
    {
        return view('laporan.cetak_leger', [
            'rombel' => $rombel,
            'data' => $raporData->buildLegerAndRanking($rombel),
            'sekolah' => Sekolah::first(),
            'setting' => DapodikSetting::current(),
        ]);
    }

    public function ranking(Request $request, RaporDataService $raporData): View
    {
        [$rombels, $selectedRombel] = $this->resolveRombels($request);
        $data = $selectedRombel ? $raporData->buildLegerAndRanking($selectedRombel) : null;

        return view('laporan.ranking', [
            'rombels' => $rombels,
            'selectedRombel' => $selectedRombel,
            'data' => $data,
        ]);
    }

    public function cetakRanking(Rombel $rombel, RaporDataService $raporData): View
    {
        return view('laporan.cetak_ranking', [
            'rombel' => $rombel,
            'data' => $raporData->buildLegerAndRanking($rombel),
            'sekolah' => Sekolah::first(),
            'setting' => DapodikSetting::current(),
        ]);
    }

    public function biodata(Request $request): View
    {
        [$rombels, $selectedRombel] = $this->resolveRombels($request);

        $rows = collect();
        if ($selectedRombel) {
            $selectedRombel->load([
                'waliKelas',
                'tahunAjaran',
                'anggotaRombels.siswa',
            ]);
            $rows = $selectedRombel->anggotaRombels
                ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
                ->values();
        }

        return view('laporan.biodata', [
            'rombels' => $rombels,
            'selectedRombel' => $selectedRombel,
            'rows' => $rows,
        ]);
    }

    public function cetakBiodataSiswa(AnggotaRombel $anggotaRombel): View
    {
        $anggotaRombel->load(['siswa', 'rombel.tahunAjaran', 'rombel.waliKelas']);

        return view('laporan.cetak_biodata', [
            'title' => 'Biodata Siswa - '.($anggotaRombel->siswa?->nama ?? ''),
            'rombel' => $anggotaRombel->rombel,
            'sheets' => [$anggotaRombel],
            'sekolah' => Sekolah::first(),
            'setting' => DapodikSetting::current(),
            'isClassPrint' => false,
        ]);
    }

    public function cetakBiodataKelas(Rombel $rombel): View
    {
        $rombel->load(['tahunAjaran', 'waliKelas', 'anggotaRombels.siswa']);

        $sheets = $rombel->anggotaRombels
            ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
            ->values()
            ->all();

        return view('laporan.cetak_biodata', [
            'title' => 'Biodata Siswa Kelas '.$rombel->nama,
            'rombel' => $rombel,
            'sheets' => $sheets,
            'sekolah' => Sekolah::first(),
            'setting' => DapodikSetting::current(),
            'isClassPrint' => true,
        ]);
    }

    protected function resolveRombels(Request $request): array
    {
        $rombels = Rombel::reguler()
            ->with('waliKelas')
            ->withCount('anggotaRombels')
            ->orderBy('tingkat_pendidikan_id')
            ->orderBy('nama')
            ->get();

        $requestedId = $request->integer('rombel_id');
        $selected = $requestedId > 0
            ? $rombels->firstWhere('id', $requestedId)
            : $rombels->first();

        return [$rombels, $selected];
    }
}
