<?php

namespace App\Http\Controllers\Walas;

use App\Http\Controllers\Controller;
use App\Models\AnggotaRombel;
use App\Models\CatatanWalas;
use App\Models\DapodikSetting;
use App\Models\MappingRapor;
use App\Models\Rombel;
use App\Models\Sekolah;
use App\Services\RaporDataService;
use App\Services\SimpleXlsxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RaporController extends Controller
{
    public function identitas(Request $request): View
    {
        return view('walas.identitas.index', [
            'rombels' => $this->getAccessibleRombels($request),
        ]);
    }

    public function saveIdentitas(Request $request, Rombel $rombel): RedirectResponse
    {
        $this->authorizeWalas($request, $rombel);

        $rows = $request->input('siswa', []);
        $anggotaList = $rombel->anggotaRombels()->with('siswa')->get()->keyBy('id');

        foreach ($rows as $anggotaId => $data) {
            $anggota = $anggotaList->get((int) $anggotaId);
            if (! $anggota || ! $anggota->siswa) {
                continue;
            }

            $nama = trim((string) ($data['nama'] ?? ''));
            $anggota->siswa->update([
                'nama' => $nama !== '' ? $nama : $anggota->siswa->nama,
                'alamat_jalan' => trim((string) ($data['alamat_jalan'] ?? '')) ?: null,
                'nama_ayah' => trim((string) ($data['nama_ayah'] ?? '')) ?: null,
                'nama_ibu' => trim((string) ($data['nama_ibu'] ?? '')) ?: null,
                'pekerjaan_ortu' => trim((string) ($data['pekerjaan_ortu'] ?? '')) ?: null,
            ]);
        }

        return back()->with('success', "Identitas & nama siswa kelas {$rombel->nama} berhasil diperbarui.");
    }

    public function absensi(Request $request): View
    {
        return view('walas.absensi.index', [
            'rombels' => $this->getAccessibleRombels($request),
        ]);
    }

    public function saveAbsensi(Request $request, Rombel $rombel): RedirectResponse
    {
        $this->authorizeWalas($request, $rombel);
        $validIds = $rombel->anggotaRombels()->pluck('id')->all();

        foreach ($request->input('absensi', []) as $anggotaRombelId => $data) {
            if (! in_array((int) $anggotaRombelId, $validIds, true)) {
                continue;
            }

            CatatanWalas::updateOrCreate(
                ['anggota_rombel_id' => (int) $anggotaRombelId],
                [
                    'sakit' => max(0, (int) ($data['sakit'] ?? 0)),
                    'izin' => max(0, (int) ($data['izin'] ?? 0)),
                    'tanpa_keterangan' => max(0, (int) ($data['tanpa_keterangan'] ?? 0)),
                ]
            );
        }

        return back()->with('success', "Absensi siswa kelas {$rombel->nama} berhasil disimpan.");
    }

    public function downloadAbsensiTemplate(Request $request, Rombel $rombel, SimpleXlsxService $xlsx): BinaryFileResponse
    {
        $this->authorizeWalas($request, $rombel);
        $rombel->load('anggotaRombels.siswa', 'anggotaRombels.catatanWalas');

        $rows = $rombel->anggotaRombels
            ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
            ->values()
            ->map(function ($anggota, $idx) {
                $cw = $anggota->catatanWalas;

                return [
                    $idx + 1,
                    $anggota->id,
                    (string) ($anggota->siswa?->nisn ?? ''),
                    (string) ($anggota->siswa?->nama ?? ''),
                    (int) ($cw?->sakit ?? 0),
                    (int) ($cw?->izin ?? 0),
                    (int) ($cw?->tanpa_keterangan ?? 0),
                ];
            })
            ->all();

        $kelas = str_replace(' ', '_', strtolower($rombel->nama));

        return $xlsx->download(
            "template_absensi_{$kelas}.xlsx",
            ['no', 'anggota_rombel_id', 'nisn', 'nama_siswa', 'sakit', 'izin', 'tanpa_keterangan'],
            $rows,
            [6, 18, 16, 32, 10, 10, 18]
        );
    }

    public function importAbsensi(Request $request, Rombel $rombel, SimpleXlsxService $xlsx): RedirectResponse
    {
        $this->authorizeWalas($request, $rombel);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120']]);

        try {
            $rows = $xlsx->readRows($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: '.$e->getMessage());
        }

        $matchedCount = $this->processWalasImport($rombel, $rows, function (AnggotaRombel $anggota, array $row) {
            CatatanWalas::updateOrCreate(
                ['anggota_rombel_id' => $anggota->id],
                [
                    'sakit' => max(0, (int) ($row['sakit'] ?? 0)),
                    'izin' => max(0, (int) ($row['izin'] ?? 0)),
                    'tanpa_keterangan' => max(0, (int) ($row['tanpa_keterangan'] ?? $row['alpa'] ?? 0)),
                ]
            );
        });

        return back()->with('success', "Import absensi kelas {$rombel->nama} selesai ({$matchedCount} siswa diperbarui).");
    }

    public function catatan(Request $request): View
    {
        return view('walas.catatan.index', [
            'rombels' => $this->getAccessibleRombels($request),
        ]);
    }

    public function saveCatatanOnly(Request $request, Rombel $rombel): RedirectResponse
    {
        $this->authorizeWalas($request, $rombel);
        $validIds = $rombel->anggotaRombels()->pluck('id')->all();

        foreach ($request->input('catatan', []) as $anggotaRombelId => $data) {
            if (! in_array((int) $anggotaRombelId, $validIds, true)) {
                continue;
            }

            CatatanWalas::updateOrCreate(
                ['anggota_rombel_id' => (int) $anggotaRombelId],
                [
                    'catatan' => trim((string) ($data['catatan'] ?? '')) ?: null,
                    'status_naik_kelas' => $data['status_naik_kelas'] ?? 'Belum Ditentukan',
                ]
            );
        }

        return back()->with('success', "Catatan wali kelas {$rombel->nama} berhasil disimpan.");
    }

    public function downloadCatatanTemplate(Request $request, Rombel $rombel, SimpleXlsxService $xlsx): BinaryFileResponse
    {
        $this->authorizeWalas($request, $rombel);
        $rombel->load('anggotaRombels.siswa', 'anggotaRombels.catatanWalas');

        $rows = $rombel->anggotaRombels
            ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
            ->values()
            ->map(function ($anggota, $idx) {
                $cw = $anggota->catatanWalas;

                return [
                    $idx + 1,
                    $anggota->id,
                    (string) ($anggota->siswa?->nisn ?? ''),
                    (string) ($anggota->siswa?->nama ?? ''),
                    (string) ($cw?->catatan ?? ''),
                    (string) ($cw?->status_naik_kelas ?? 'Belum Ditentukan'),
                ];
            })
            ->all();

        $kelas = str_replace(' ', '_', strtolower($rombel->nama));

        return $xlsx->download(
            "template_catatan_walas_{$kelas}.xlsx",
            ['no', 'anggota_rombel_id', 'nisn', 'nama_siswa', 'catatan', 'status_naik_kelas'],
            $rows,
            [6, 18, 16, 32, 45, 22]
        );
    }

    public function importCatatan(Request $request, Rombel $rombel, SimpleXlsxService $xlsx): RedirectResponse
    {
        $this->authorizeWalas($request, $rombel);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120']]);

        try {
            $rows = $xlsx->readRows($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: '.$e->getMessage());
        }

        $allowedStatus = ['Belum Ditentukan', 'Naik Kelas', 'Tinggal Kelas', 'Lulus', 'Tidak Lulus'];

        $matchedCount = $this->processWalasImport($rombel, $rows, function (AnggotaRombel $anggota, array $row) use ($allowedStatus) {
            $status = trim((string) ($row['status_naik_kelas'] ?? 'Belum Ditentukan'));
            if (! in_array($status, $allowedStatus, true)) {
                $status = 'Belum Ditentukan';
            }

            CatatanWalas::updateOrCreate(
                ['anggota_rombel_id' => $anggota->id],
                [
                    'catatan' => trim((string) ($row['catatan'] ?? '')) ?: null,
                    'status_naik_kelas' => $status,
                ]
            );
        });

        return back()->with('success', "Import catatan wali kelas {$rombel->nama} selesai ({$matchedCount} siswa diperbarui).");
    }

    public function index(Request $request): View
    {
        $rombels = $this->getAccessibleRombels($request);
        $rombels->load(['pembelajarans', 'anggotaRombels.nilais' => fn ($q) => $q->whereNotNull('nilai_akhir')]);

        return view('walas.rapor.index', [
            'rombels' => $rombels,
        ]);
    }

    public function saveCatatan(Request $request, Rombel $rombel): RedirectResponse
    {
        $this->authorizeWalas($request, $rombel);

        foreach ($request->input('catatan', []) as $anggotaRombelId => $data) {
            CatatanWalas::updateOrCreate(
                ['anggota_rombel_id' => (int) $anggotaRombelId],
                [
                    'sakit' => max(0, (int) ($data['sakit'] ?? 0)),
                    'izin' => max(0, (int) ($data['izin'] ?? 0)),
                    'tanpa_keterangan' => max(0, (int) ($data['tanpa_keterangan'] ?? 0)),
                    'catatan' => $data['catatan'] ?? null,
                    'status_naik_kelas' => $data['status_naik_kelas'] ?? 'Belum Ditentukan',
                ]
            );
        }

        return back()->with('success', "Data kehadiran & catatan wali kelas {$rombel->nama} berhasil disimpan.");
    }

    public function cetak(Request $request, AnggotaRombel $anggotaRombel, RaporDataService $raporData): View
    {
        $user = $request->user();
        $anggotaRombel->load([
            'siswa',
            'rombel.tahunAjaran',
            'rombel.waliKelas',
            'rombel.pembelajarans.mataPelajaran',
            'nilais.pembelajaran.mataPelajaran',
            'catatanWalas',
            'nilaiEkskuls.ekstrakurikuler',
        ]);

        $isOwnerSiswa = $user->siswa && $user->siswa->id === $anggotaRombel->siswa_id;
        if (! $isOwnerSiswa) {
            $this->authorizeWalas($request, $anggotaRombel->rombel);
        }

        $sekolah = Sekolah::first();
        $setting = DapodikSetting::current();
        $mappings = MappingRapor::where('tingkat_pendidikan_id', $anggotaRombel->rombel->tingkat_pendidikan_id)
            ->get()
            ->keyBy('mata_pelajaran_id');

        return view('walas.rapor.cetak', $raporData->buildRaporSheet(
            $anggotaRombel,
            $anggotaRombel->rombel,
            $mappings,
            $sekolah,
            $setting
        ));
    }

    public function cetakKelas(Request $request, Rombel $rombel, RaporDataService $raporData): View
    {
        $this->authorizeWalas($request, $rombel);

        return view('walas.rapor.cetak_kelas', [
            'rombel' => $rombel,
            'sheets' => $this->buildClassSheets($rombel, $raporData),
        ]);
    }

    public function cetakFull(Request $request, AnggotaRombel $anggotaRombel, RaporDataService $raporData): View
    {
        $user = $request->user();
        $anggotaRombel->load([
            'siswa',
            'rombel.tahunAjaran',
            'rombel.waliKelas',
            'rombel.pembelajarans.mataPelajaran',
            'nilais',
            'catatanWalas',
            'nilaiEkskuls.ekstrakurikuler',
        ]);

        $isOwnerSiswa = $user->siswa && $user->siswa->id === $anggotaRombel->siswa_id;
        if (! $isOwnerSiswa) {
            $this->authorizeWalas($request, $anggotaRombel->rombel);
        }

        $sekolah = Sekolah::first();
        $setting = DapodikSetting::current();
        $mappings = MappingRapor::where('tingkat_pendidikan_id', $anggotaRombel->rombel->tingkat_pendidikan_id)
            ->get()
            ->keyBy('mata_pelajaran_id');

        $sheet = $raporData->buildRaporSheet($anggotaRombel, $anggotaRombel->rombel, $mappings, $sekolah, $setting);

        return view('walas.rapor.cetak_full', [
            'title' => 'Raport Full - '.($anggotaRombel->siswa?->nama ?? ''),
            'sheets' => [$sheet],
        ]);
    }

    public function cetakFullKelas(Request $request, Rombel $rombel, RaporDataService $raporData): View
    {
        $this->authorizeWalas($request, $rombel);

        return view('walas.rapor.cetak_full', [
            'title' => "Raport Full Kelas {$rombel->nama}",
            'sheets' => $this->buildClassSheets($rombel, $raporData),
        ]);
    }

    public function cetakRanking(Request $request, Rombel $rombel, RaporDataService $raporData): View
    {
        $this->authorizeWalas($request, $rombel);

        return view('laporan.cetak_ranking', [
            'rombel' => $rombel,
            'data' => $raporData->buildLegerAndRanking($rombel),
            'sekolah' => Sekolah::first(),
            'setting' => DapodikSetting::current(),
        ]);
    }

    public function cetakBiodataSiswa(Request $request, AnggotaRombel $anggotaRombel): View
    {
        $anggotaRombel->load(['siswa', 'rombel.tahunAjaran', 'rombel.waliKelas']);
        $this->authorizeWalas($request, $anggotaRombel->rombel);

        return view('laporan.cetak_biodata', [
            'title' => 'Biodata Siswa - '.($anggotaRombel->siswa?->nama ?? ''),
            'rombel' => $anggotaRombel->rombel,
            'sheets' => [$anggotaRombel],
            'sekolah' => Sekolah::first(),
            'setting' => DapodikSetting::current(),
            'isClassPrint' => false,
        ]);
    }

    public function cetakBiodataKelas(Request $request, Rombel $rombel): View
    {
        $this->authorizeWalas($request, $rombel);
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

    protected function buildClassSheets(Rombel $rombel, RaporDataService $raporData): array
    {
        $rombel->load([
            'tahunAjaran',
            'waliKelas',
            'pembelajarans.mataPelajaran',
            'anggotaRombels' => fn ($q) => $q->with([
                'siswa',
                'nilais',
                'catatanWalas',
                'nilaiEkskuls.ekstrakurikuler',
            ]),
        ]);

        $sekolah = Sekolah::first();
        $setting = DapodikSetting::current();
        $mappings = MappingRapor::where('tingkat_pendidikan_id', $rombel->tingkat_pendidikan_id)
            ->get()
            ->keyBy('mata_pelajaran_id');

        return $rombel->anggotaRombels
            ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
            ->values()
            ->map(fn ($anggota) => $raporData->buildRaporSheet($anggota, $rombel, $mappings, $sekolah, $setting))
            ->all();
    }

    protected function getAccessibleRombels(Request $request): Collection
    {
        $user = $request->user();
        $query = Rombel::reguler()->with(['waliKelas', 'tahunAjaran', 'anggotaRombels.siswa', 'anggotaRombels.catatanWalas']);

        if (! $user->hasRole(['admin', 'kepsek']) && $user->gtk) {
            $query->where('wali_kelas_gtk_id', $user->gtk->id);
        } elseif (! $user->hasRole(['admin', 'kepsek'])) {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('tingkat_pendidikan_id')->orderBy('nama')->get();
    }

    protected function processWalasImport(Rombel $rombel, array $rows, callable $callback): int
    {
        $rombel->load('anggotaRombels.siswa');
        $anggotaList = $rombel->anggotaRombels;
        $byId = $anggotaList->keyBy('id');
        $byNisn = $anggotaList->filter(fn ($a) => ! empty($a->siswa?->nisn))->keyBy(fn ($a) => (string) $a->siswa->nisn);
        $byNama = $anggotaList->filter(fn ($a) => ! empty($a->siswa?->nama))->keyBy(fn ($a) => strtolower(trim($a->siswa->nama)));

        $count = 0;
        foreach ($rows as $row) {
            $anggota = null;
            $arId = (int) ($row['anggota_rombel_id'] ?? 0);
            if ($arId > 0 && $byId->has($arId)) {
                $anggota = $byId->get($arId);
            } elseif (! empty($row['nisn']) && $byNisn->has(trim((string) $row['nisn']))) {
                $anggota = $byNisn->get(trim((string) $row['nisn']));
            } elseif (! empty($row['nama_siswa']) && $byNama->has(strtolower(trim((string) $row['nama_siswa'])))) {
                $anggota = $byNama->get(strtolower(trim((string) $row['nama_siswa'])));
            }

            if (! $anggota) {
                continue;
            }

            $callback($anggota, $row);
            $count++;
        }

        return $count;
    }

    protected function authorizeWalas(Request $request, Rombel $rombel): void
    {
        $user = $request->user();
        if ($user->hasRole(['admin', 'kepsek'])) {
            return;
        }

        if (! $user->gtk || $rombel->wali_kelas_gtk_id !== $user->gtk->id) {
            abort(403, 'Anda bukan wali kelas untuk rombel ini.');
        }
    }
}
