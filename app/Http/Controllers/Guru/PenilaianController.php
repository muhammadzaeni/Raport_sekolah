<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Nilai;
use App\Models\Pembelajaran;
use App\Models\TujuanPembelajaran;
use App\Services\PenilaianProgressService;
use App\Services\SimpleXlsxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PenilaianController extends Controller
{
    public function tpIndex(Request $request): View
    {
        $user = $request->user();
        $tingkat = $request->string('tingkat')->toString();
        $mapelId = $request->integer('mata_pelajaran_id');
        $pembelajaranId = $request->integer('pembelajaran_id');

        $allMyPembelajarans = $this->getAccessiblePembelajarans($user);

        $availableMapels = $allMyPembelajarans
            ->pluck('mataPelajaran')
            ->filter()
            ->unique('id')
            ->sortBy('nama')
            ->values();

        $filteredPembelajarans = $allMyPembelajarans
            ->when(in_array($tingkat, ['10', '11', '12'], true), fn (Collection $c) => $c->filter(fn ($p) => $p->rombel?->tingkat_pendidikan_id === $tingkat))
            ->when($mapelId > 0, fn (Collection $c) => $c->where('mata_pelajaran_id', $mapelId))
            ->values();

        $targetPembelajarans = $pembelajaranId > 0
            ? $filteredPembelajarans->where('id', $pembelajaranId)->values()
            : $filteredPembelajarans;

        $targetPembelajarans->load(['rombel', 'mataPelajaran', 'tujuanPembelajarans']);

        return view('guru.tp.index', [
            'tingkat' => $tingkat,
            'mapelId' => $mapelId,
            'pembelajaranId' => $pembelajaranId,
            'availableMapels' => $availableMapels,
            'filteredPembelajarans' => $filteredPembelajarans,
            'targetPembelajarans' => $targetPembelajarans,
        ]);
    }

    public function tpStoreBulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tingkat' => ['nullable', 'string'],
            'mata_pelajaran_id' => ['nullable', 'integer'],
            'pembelajaran_id' => ['nullable', 'integer'],
            'kode_tp' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['required', 'string', 'max:1000'],
        ]);

        $targets = $this->resolveTpTargets($request);
        if ($targets->isEmpty()) {
            return back()->with('error', 'Pilih tingkat / mapel / kelas yang valid terlebih dahulu.');
        }

        foreach ($targets as $pemb) {
            TujuanPembelajaran::create([
                'pembelajaran_id' => $pemb->id,
                'kode_tp' => trim((string) ($validated['kode_tp'] ?? '')) ?: 'TP.'.($pemb->tujuanPembelajarans()->count() + 1),
                'deskripsi' => trim($validated['deskripsi']),
                'urutan' => $pemb->tujuanPembelajarans()->count() + 1,
            ]);
        }

        return back()->with('success', "Tujuan Pembelajaran berhasil ditambahkan ke {$targets->count()} kelas.");
    }

    public function downloadTpTemplate(Request $request, SimpleXlsxService $xlsx): BinaryFileResponse|RedirectResponse
    {
        $targets = $this->resolveTpTargets($request);
        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada data pembelajaran yang cocok untuk template TP.');
        }

        $first = $targets->first();
        $existing = $first->tujuanPembelajarans;
        $rows = [];

        if ($existing->isNotEmpty()) {
            foreach ($existing as $tp) {
                $rows[] = [$tp->kode_tp, $tp->deskripsi];
            }
        } else {
            $rows = [
                ['TP.1', 'Contoh: Memahami konsep dasar materi semester ini secara mandiri.'],
                ['TP.2', 'Contoh: Menerapkan keterampilan pemecahan masalah dalam kehidupan sehari-hari.'],
            ];
        }

        $slugMapel = str_replace(' ', '_', strtolower($first->mataPelajaran?->nama ?? 'mapel'));

        return $xlsx->download("template_tp_{$slugMapel}.xlsx", ['kode_tp', 'deskripsi_tp'], $rows, [16, 65]);
    }

    public function importTp(Request $request, SimpleXlsxService $xlsx): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        $targets = $this->resolveTpTargets($request);
        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada kelas/mapel target untuk import TP.');
        }

        try {
            $rows = $xlsx->readRows($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file: '.$e->getMessage());
        }

        $imported = 0;
        foreach ($targets as $pemb) {
            foreach ($rows as $idx => $row) {
                $deskripsi = trim((string) ($row['deskripsi_tp'] ?? $row['deskripsi'] ?? ''));
                if ($deskripsi === '') {
                    continue;
                }

                $kode = trim((string) ($row['kode_tp'] ?? $row['kode'] ?? '')) ?: 'TP.'.($pemb->tujuanPembelajarans()->count() + 1);

                TujuanPembelajaran::updateOrCreate(
                    [
                        'pembelajaran_id' => $pemb->id,
                        'kode_tp' => $kode,
                    ],
                    [
                        'deskripsi' => $deskripsi,
                        'urutan' => $idx + 1,
                    ]
                );
                $imported++;
            }
        }

        return back()->with('success', "Import TP selesai ({$imported} entri TP diproses).");
    }

    public function index(Request $request, PenilaianProgressService $progressService): View
    {
        $user = $request->user();
        $isAdminOrKepsek = $user->hasRole(['admin', 'kepsek']);
        $tingkat = $request->string('tingkat')->toString();
        $mapelId = $request->integer('mata_pelajaran_id');

        if ($isAdminOrKepsek) {
            $allPembelajarans = $progressService->queryPembelajaransWithProgress();
        } elseif ($user->gtk) {
            $allPembelajarans = $progressService->queryPembelajaransWithProgress($user->gtk->id);
        } else {
            $allPembelajarans = collect();
        }

        $availableMapels = $allPembelajarans->pluck('mataPelajaran')->filter()->unique('id')->sortBy('nama')->values();

        $filtered = $allPembelajarans
            ->when(in_array($tingkat, ['10', '11', '12'], true), fn (Collection $c) => $c->filter(fn ($p) => $p->rombel?->tingkat_pendidikan_id === $tingkat))
            ->when($mapelId > 0, fn (Collection $c) => $c->where('mata_pelajaran_id', $mapelId))
            ->values();

        return view('guru.penilaian.index', [
            'pembelajarans' => $filtered,
            'guruSummary' => $progressService->summarizeGuruProgress($allPembelajarans),
            'availableMapels' => $availableMapels,
            'tingkat' => $tingkat,
            'mapelId' => $mapelId,
        ]);
    }

    public function show(Request $request, Pembelajaran $pembelajaran): View
    {
        $this->authorizePembelajaran($request, $pembelajaran);

        $pembelajaran->load([
            'rombel.anggotaRombels.siswa',
            'mataPelajaran',
            'tujuanPembelajarans',
        ]);

        $nilais = Nilai::where('pembelajaran_id', $pembelajaran->id)
            ->get()
            ->keyBy('anggota_rombel_id');

        return view('guru.penilaian.show', [
            'pembelajaran' => $pembelajaran,
            'nilais' => $nilais,
        ]);
    }

    public function downloadNilaiTemplate(Request $request, Pembelajaran $pembelajaran, SimpleXlsxService $xlsx): BinaryFileResponse
    {
        $this->authorizePembelajaran($request, $pembelajaran);

        $pembelajaran->load(['rombel.anggotaRombels.siswa', 'mataPelajaran']);
        $nilais = Nilai::where('pembelajaran_id', $pembelajaran->id)->get()->keyBy('anggota_rombel_id');

        $rows = $pembelajaran->rombel->anggotaRombels
            ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
            ->values()
            ->map(function ($anggota, $idx) use ($nilais) {
                $n = $nilais->get($anggota->id);

                return [
                    $idx + 1,
                    $anggota->id,
                    (string) ($anggota->siswa?->nisn ?? ''),
                    (string) ($anggota->siswa?->nama ?? ''),
                    $n?->nilai_akhir ?? '',
                    (string) ($n?->deskripsi_tercapai ?? ''),
                    (string) ($n?->deskripsi_bimbingan ?? ''),
                ];
            })
            ->all();

        $kelas = str_replace(' ', '_', strtolower($pembelajaran->rombel->nama));
        $mapel = str_replace(' ', '_', strtolower($pembelajaran->mataPelajaran->nama));

        return $xlsx->download(
            "template_nilai_{$kelas}_{$mapel}.xlsx",
            ['no', 'anggota_rombel_id', 'nisn', 'nama_siswa', 'nilai_akhir', 'deskripsi_tercapai', 'deskripsi_bimbingan'],
            $rows,
            [6, 18, 16, 32, 14, 42, 42]
        );
    }

    public function importNilai(Request $request, Pembelajaran $pembelajaran, SimpleXlsxService $xlsx): RedirectResponse
    {
        $this->authorizePembelajaran($request, $pembelajaran);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        try {
            $rows = $xlsx->readRows($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: '.$e->getMessage());
        }

        $pembelajaran->load('rombel.anggotaRombels.siswa');
        $anggotaList = $pembelajaran->rombel->anggotaRombels;
        $byId = $anggotaList->keyBy('id');
        $byNisn = $anggotaList->filter(fn ($a) => ! empty($a->siswa?->nisn))->keyBy(fn ($a) => (string) $a->siswa->nisn);
        $byNama = $anggotaList->filter(fn ($a) => ! empty($a->siswa?->nama))->keyBy(fn ($a) => strtolower(trim($a->siswa->nama)));

        $updated = 0;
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

            $rawNilai = trim((string) ($row['nilai_akhir'] ?? $row['nilai'] ?? ''));
            $nilaiAkhir = ($rawNilai !== '' && is_numeric($rawNilai))
                ? max(0, min(100, (int) round((float) $rawNilai)))
                : null;

            $existing = Nilai::where('pembelajaran_id', $pembelajaran->id)
                ->where('anggota_rombel_id', $anggota->id)
                ->first();

            $descTercapai = trim((string) ($row['deskripsi_tercapai'] ?? ''));
            $descBimbingan = trim((string) ($row['deskripsi_bimbingan'] ?? ''));

            Nilai::updateOrCreate(
                [
                    'pembelajaran_id' => $pembelajaran->id,
                    'anggota_rombel_id' => $anggota->id,
                ],
                [
                    'nilai_akhir' => $nilaiAkhir ?? $existing?->nilai_akhir,
                    'deskripsi_tercapai' => $descTercapai !== '' ? $descTercapai : $existing?->deskripsi_tercapai,
                    'deskripsi_bimbingan' => $descBimbingan !== '' ? $descBimbingan : $existing?->deskripsi_bimbingan,
                ]
            );
            $updated++;
        }

        return back()->with('success', "Import nilai raport selesai ({$updated} siswa diperbarui).");
    }

    public function storeTp(Request $request, Pembelajaran $pembelajaran): RedirectResponse
    {
        $this->authorizePembelajaran($request, $pembelajaran);

        $validated = $request->validate([
            'kode_tp' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['required', 'string', 'max:1000'],
        ]);

        TujuanPembelajaran::create([
            'pembelajaran_id' => $pembelajaran->id,
            'kode_tp' => $validated['kode_tp'] ?: 'TP.'.($pembelajaran->tujuanPembelajarans()->count() + 1),
            'deskripsi' => $validated['deskripsi'],
            'urutan' => $pembelajaran->tujuanPembelajarans()->count() + 1,
        ]);

        return back()->with('success', 'Tujuan Pembelajaran (TP) berhasil ditambahkan.');
    }

    public function destroyTp(Request $request, TujuanPembelajaran $tp): RedirectResponse
    {
        $this->authorizePembelajaran($request, $tp->pembelajaran);
        $tp->delete();

        return back()->with('success', 'Tujuan Pembelajaran berhasil dihapus.');
    }

    public function saveNilai(Request $request, Pembelajaran $pembelajaran): RedirectResponse
    {
        $this->authorizePembelajaran($request, $pembelajaran);

        $rows = $request->input('nilai', []);
        $tps = $pembelajaran->tujuanPembelajarans->keyBy('id');

        foreach ($rows as $anggotaRombelId => $data) {
            $nilaiAkhir = isset($data['nilai_akhir']) && $data['nilai_akhir'] !== ''
                ? max(0, min(100, (int) $data['nilai_akhir']))
                : null;

            $tercapaiIds = array_map('intval', $data['tp_tercapai'] ?? []);
            $bimbinganIds = array_map('intval', $data['tp_perlu_bimbingan'] ?? []);

            $deskripsiTercapai = trim((string) ($data['deskripsi_tercapai'] ?? ''));
            $deskripsiBimbingan = trim((string) ($data['deskripsi_bimbingan'] ?? ''));

            if ($deskripsiTercapai === '' && ! empty($tercapaiIds)) {
                $kalimat = collect($tercapaiIds)
                    ->map(fn ($id) => $tps->get($id)?->deskripsi)
                    ->filter()
                    ->implode('; ');
                if ($kalimat !== '') {
                    $deskripsiTercapai = "Menunjukkan penguasaan yang baik dalam: {$kalimat}.";
                }
            }

            if ($deskripsiBimbingan === '' && ! empty($bimbinganIds)) {
                $kalimat = collect($bimbinganIds)
                    ->map(fn ($id) => $tps->get($id)?->deskripsi)
                    ->filter()
                    ->implode('; ');
                if ($kalimat !== '') {
                    $deskripsiBimbingan = "Perlu pendampingan dan penguatan dalam: {$kalimat}.";
                }
            }

            Nilai::updateOrCreate(
                [
                    'pembelajaran_id' => $pembelajaran->id,
                    'anggota_rombel_id' => (int) $anggotaRombelId,
                ],
                [
                    'nilai_akhir' => $nilaiAkhir,
                    'tp_tercapai' => $tercapaiIds,
                    'tp_perlu_bimbingan' => $bimbinganIds,
                    'deskripsi_tercapai' => $deskripsiTercapai ?: null,
                    'deskripsi_bimbingan' => $deskripsiBimbingan ?: null,
                ]
            );
        }

        return back()->with('success', 'Nilai dan deskripsi capaian kompetensi berhasil disimpan.');
    }

    protected function getAccessiblePembelajarans($user): Collection
    {
        $query = Pembelajaran::with(['rombel', 'mataPelajaran', 'tujuanPembelajarans'])
            ->whereHas('rombel', fn ($r) => $r->whereIn('jenis_rombel', ['reguler', 'matpel_pilihan']));

        if (! $user->hasRole(['admin', 'kepsek']) && $user->gtk) {
            $query->where('gtk_id', $user->gtk->id);
        } elseif (! $user->hasRole(['admin', 'kepsek'])) {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('rombel_id')->orderBy('id')->get();
    }

    protected function resolveTpTargets(Request $request): Collection
    {
        $tingkat = $request->string('tingkat')->toString();
        $mapelId = $request->integer('mata_pelajaran_id');
        $pembelajaranId = $request->integer('pembelajaran_id');

        $all = $this->getAccessiblePembelajarans($request->user());

        return $all
            ->when(in_array($tingkat, ['10', '11', '12'], true), fn (Collection $c) => $c->filter(fn ($p) => $p->rombel?->tingkat_pendidikan_id === $tingkat))
            ->when($mapelId > 0, fn (Collection $c) => $c->where('mata_pelajaran_id', $mapelId))
            ->when($pembelajaranId > 0, fn (Collection $c) => $c->where('id', $pembelajaranId))
            ->values();
    }

    protected function authorizePembelajaran(Request $request, Pembelajaran $pembelajaran): void
    {
        $user = $request->user();
        if ($user->hasRole(['admin', 'kepsek'])) {
            return;
        }

        if (! $user->gtk || $pembelajaran->gtk_id !== $user->gtk->id) {
            abort(403, 'Anda bukan guru pengampu mata pelajaran di rombel ini.');
        }
    }
}
