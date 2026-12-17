<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaRombel;
use App\Models\MappingRapor;
use App\Models\Nilai;
use App\Models\Pembelajaran;
use App\Models\Rombel;
use App\Models\Siswa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenilaianSiswaController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $tingkat = $request->string('tingkat')->toString();
        $rombelId = $request->integer('rombel_id');
        $selectedAnggotaId = $request->integer('anggota_rombel_id');

        $rombels = Rombel::reguler()
            ->orderBy('tingkat_pendidikan_id')
            ->orderBy('nama')
            ->get();

        $siswaQuery = AnggotaRombel::with(['siswa', 'rombel.pembelajarans'])
            ->withCount(['nilais as filled_nilais_count' => fn ($n) => $n->whereNotNull('nilai_akhir')])
            ->whereHas('rombel', function ($r) use ($tingkat, $rombelId) {
                $r->where('jenis_rombel', 'reguler')
                    ->when(in_array($tingkat, ['10', '11', '12'], true), fn ($q2) => $q2->where('tingkat_pendidikan_id', $tingkat))
                    ->when($rombelId > 0, fn ($q2) => $q2->where('id', $rombelId));
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('siswa', function ($s) use ($q) {
                    $s->where('nama', 'like', "%{$q}%")
                        ->orWhere('nisn', 'like', "%{$q}%")
                        ->orWhere('nipd', 'like', "%{$q}%");
                });
            })
            ->orderBy(
                Siswa::select('nama')->whereColumn('siswas.id', 'anggota_rombels.siswa_id')
            );

        $perPage = $this->resolvePerPage($request, (clone $siswaQuery)->count());
        $anggotaList = $siswaQuery->paginate($perPage)->withQueryString();

        $selectedAnggota = null;
        if ($selectedAnggotaId > 0) {
            $selectedAnggota = AnggotaRombel::with(['siswa', 'rombel'])
                ->whereHas('rombel', fn ($r) => $r->where('jenis_rombel', 'reguler'))
                ->find($selectedAnggotaId);
        } elseif ($anggotaList->isNotEmpty()) {
            $selectedAnggota = $anggotaList->first();
        }

        $mapelItems = collect();
        if ($selectedAnggota) {
            $selectedAnggota->load([
                'siswa',
                'rombel.pembelajarans' => fn ($p) => $p->with(['mataPelajaran', 'gtk', 'tujuanPembelajarans']),
                'nilais',
            ]);

            $mappings = MappingRapor::where('tingkat_pendidikan_id', $selectedAnggota->rombel->tingkat_pendidikan_id)
                ->get()
                ->keyBy('mata_pelajaran_id');

            $kelompokOrder = array_flip(MappingRapor::KELOMPOK_OPTIONS);
            $regulerNilais = $selectedAnggota->nilais->keyBy('pembelajaran_id');

            foreach ($selectedAnggota->rombel->pembelajarans as $pemb) {
                $mapelItems->push([
                    'pembelajaran' => $pemb,
                    'target_anggota_id' => $selectedAnggota->id,
                    'nilai' => $regulerNilais->get($pemb->id),
                    'jenis_kelas' => 'Reguler',
                ]);
            }

            // Sertakan mapel pilihan yang diikuti siswa di kelas tersebut
            $pilihanMemberships = AnggotaRombel::with([
                'rombel.pembelajarans' => fn ($p) => $p->with(['mataPelajaran', 'gtk', 'tujuanPembelajarans']),
                'nilais',
            ])
                ->where('siswa_id', $selectedAnggota->siswa_id)
                ->where('id', '!=', $selectedAnggota->id)
                ->whereHas('rombel', fn ($r) => $r->where('jenis_rombel', 'matpel_pilihan'))
                ->get();

            foreach ($pilihanMemberships as $pm) {
                $pmNilais = $pm->nilais->keyBy('pembelajaran_id');
                foreach ($pm->rombel->pembelajarans as $pemb) {
                    $mapelItems->push([
                        'pembelajaran' => $pemb,
                        'target_anggota_id' => $pm->id,
                        'nilai' => $pmNilais->get($pemb->id),
                        'jenis_kelas' => 'Mapel Pilihan',
                    ]);
                }
            }

            $mapelItems = $mapelItems
                ->unique(fn ($item) => $item['pembelajaran']->id)
                ->sortBy(function ($item) use ($mappings, $kelompokOrder) {
                    $p = $item['pembelajaran'];
                    $map = $mappings->get($p->mata_pelajaran_id);
                    $kel = $map?->kelompok ?? MappingRapor::normalizeKelompok($p->mataPelajaran?->kelompok);
                    $kOrd = $kelompokOrder[$kel] ?? 99;
                    $uOrd = $map?->nomor_urut ?? ($p->mataPelajaran?->urutan ?? 999);

                    return sprintf('%02d-%04d', $kOrd, $uOrd);
                })
                ->values()
                ->map(function ($item) use ($mappings) {
                    $p = $item['pembelajaran'];
                    $map = $mappings->get($p->mata_pelajaran_id);
                    $item['display_nama'] = $map ? ($map->nama_lokal ?: $map->nama_mapel) : ($p->mataPelajaran?->nama ?? '-');
                    $item['kelompok'] = $map?->kelompok ?? MappingRapor::normalizeKelompok($p->mataPelajaran?->kelompok);

                    return $item;
                });
        }

        return view('admin.penilaian.index', [
            'q' => $q,
            'tingkat' => $tingkat,
            'rombelId' => $rombelId,
            'rombels' => $rombels,
            'anggotaList' => $anggotaList,
            'selectedAnggota' => $selectedAnggota,
            'mapelItems' => $mapelItems,
        ]);
    }

    public function save(Request $request, AnggotaRombel $anggotaRombel): RedirectResponse
    {
        $rows = $request->input('nilai', []);
        if (! is_array($rows)) {
            return back()->with('error', 'Data nilai tidak valid.');
        }

        // Pastikan setiap target_anggota_id benar-benar milik siswa ini
        $allowedAnggotaIds = AnggotaRombel::where('siswa_id', $anggotaRombel->siswa_id)
            ->pluck('id')
            ->all();

        $savedCount = 0;
        foreach ($rows as $pembelajaranId => $data) {
            $pembId = (int) $pembelajaranId;
            $targetAnggotaId = (int) ($data['target_anggota_id'] ?? $anggotaRombel->id);

            if (! in_array($targetAnggotaId, $allowedAnggotaIds, true)) {
                continue;
            }

            $pembelajaran = Pembelajaran::with('tujuanPembelajarans')->find($pembId);
            if (! $pembelajaran) {
                continue;
            }

            $nilaiAkhir = isset($data['nilai_akhir']) && $data['nilai_akhir'] !== ''
                ? max(0, min(100, (int) $data['nilai_akhir']))
                : null;

            $tercapaiIds = array_map('intval', $data['tp_tercapai'] ?? []);
            $bimbinganIds = array_map('intval', $data['tp_perlu_bimbingan'] ?? []);
            $tps = $pembelajaran->tujuanPembelajarans->keyBy('id');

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
                    'anggota_rombel_id' => $targetAnggotaId,
                ],
                [
                    'nilai_akhir' => $nilaiAkhir,
                    'tp_tercapai' => $tercapaiIds,
                    'tp_perlu_bimbingan' => $bimbinganIds,
                    'deskripsi_tercapai' => $deskripsiTercapai ?: null,
                    'deskripsi_bimbingan' => $deskripsiBimbingan ?: null,
                ]
            );
            $savedCount++;
        }

        return back()->with('success', "Nilai & TP untuk {$anggotaRombel->siswa?->nama} ({$savedCount} mata pelajaran) berhasil disimpan.");
    }
}
