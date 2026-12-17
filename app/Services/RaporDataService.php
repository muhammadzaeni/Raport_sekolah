<?php

namespace App\Services;

use App\Models\AnggotaRombel;
use App\Models\DapodikSetting;
use App\Models\MappingRapor;
use App\Models\Rombel;
use App\Models\Sekolah;

class RaporDataService
{
    public function buildRaporSheet(
        AnggotaRombel $anggotaRombel,
        Rombel $rombel,
        $mappings,
        ?Sekolah $sekolah,
        DapodikSetting $setting
    ): array {
        $nilaiMap = $anggotaRombel->nilais->keyBy('pembelajaran_id');
        $allPembelajarans = $rombel->pembelajarans;

        // Sertakan mata pelajaran pilihan yang diikuti siswa pada rombel matpel_pilihan
        if ($anggotaRombel->siswa_id) {
            $pilihanMemberships = AnggotaRombel::with(['rombel.pembelajarans.mataPelajaran', 'nilais'])
                ->where('siswa_id', $anggotaRombel->siswa_id)
                ->where('id', '!=', $anggotaRombel->id)
                ->whereHas('rombel', fn ($q) => $q->where('jenis_rombel', 'matpel_pilihan'))
                ->get();

            foreach ($pilihanMemberships as $pm) {
                $allPembelajarans = $allPembelajarans->merge($pm->rombel->pembelajarans);
                foreach ($pm->nilais as $pn) {
                    $nilaiMap->put($pn->pembelajaran_id, $pn);
                }
            }
        }

        $kelompokOrder = array_flip(MappingRapor::KELOMPOK_OPTIONS);

        $pembelajarans = $allPembelajarans
            ->unique('id')
            ->sortBy(function ($p) use ($mappings) {
                $map = $mappings->get($p->mata_pelajaran_id);

                return $map?->nomor_urut ?? ($p->mataPelajaran->urutan ?? 999);
            })
            ->groupBy(function ($p) use ($mappings) {
                $map = $mappings->get($p->mata_pelajaran_id);

                return $map?->kelompok ?? MappingRapor::normalizeKelompok($p->mataPelajaran->kelompok);
            })
            ->sortBy(fn ($items, $kelompok) => $kelompokOrder[$kelompok] ?? 99);

        return [
            'anggota' => $anggotaRombel,
            'siswa' => $anggotaRombel->siswa,
            'rombel' => $rombel,
            'sekolah' => $sekolah,
            'setting' => $setting,
            'pembelajaranGroups' => $pembelajarans,
            'mappings' => $mappings,
            'nilaiMap' => $nilaiMap,
        ];
    }

    public function buildLegerAndRanking(Rombel $rombel): array
    {
        $rombel->load([
            'waliKelas',
            'tahunAjaran',
            'pembelajarans.mataPelajaran',
            'anggotaRombels' => fn ($q) => $q->with([
                'siswa',
                'catatanWalas',
                'nilais' => fn ($n) => $n->whereNotNull('nilai_akhir'),
            ]),
        ]);

        $mappings = MappingRapor::where('tingkat_pendidikan_id', $rombel->tingkat_pendidikan_id)
            ->get()
            ->keyBy('mata_pelajaran_id');

        $kelompokOrder = array_flip(MappingRapor::KELOMPOK_OPTIONS);

        $pembelajarans = $rombel->pembelajarans
            ->sortBy(function ($p) use ($mappings, $kelompokOrder) {
                $map = $mappings->get($p->mata_pelajaran_id);
                $kel = $map?->kelompok ?? MappingRapor::normalizeKelompok($p->mataPelajaran->kelompok);
                $kOrd = $kelompokOrder[$kel] ?? 99;
                $uOrd = $map?->nomor_urut ?? ($p->mataPelajaran->urutan ?? 999);

                return sprintf('%02d-%04d', $kOrd, $uOrd);
            })
            ->values()
            ->map(function ($p) use ($mappings) {
                $map = $mappings->get($p->mata_pelajaran_id);
                $p->setAttribute('display_nama', $map ? ($map->nama_lokal ?: $map->nama_mapel) : $p->mataPelajaran->nama);

                return $p;
            });

        $rows = $rombel->anggotaRombels
            ->sortBy(fn ($a) => $a->siswa?->nama ?? '')
            ->values()
            ->map(function (AnggotaRombel $anggota) use ($pembelajarans) {
                $nilaiByPemb = $anggota->nilais->keyBy('pembelajaran_id');
                $scores = [];
                $total = 0;
                $filled = 0;

                foreach ($pembelajarans as $pemb) {
                    $val = $nilaiByPemb->get($pemb->id)?->nilai_akhir;
                    $scores[$pemb->id] = $val;
                    if ($val !== null) {
                        $total += (int) $val;
                        $filled++;
                    }
                }

                $avg = $filled > 0 ? round($total / $filled, 2) : 0;

                return [
                    'anggota' => $anggota,
                    'siswa' => $anggota->siswa,
                    'scores' => $scores,
                    'total_nilai' => $total,
                    'mapel_dinilai' => $filled,
                    'rata_rata' => $avg,
                    'catatan_walas' => $anggota->catatanWalas,
                ];
            });

        $sortedForRank = $rows
            ->sort(function ($a, $b) {
                if ($b['total_nilai'] !== $a['total_nilai']) {
                    return $b['total_nilai'] <=> $a['total_nilai'];
                }
                if ($b['rata_rata'] !== $a['rata_rata']) {
                    return $b['rata_rata'] <=> $a['rata_rata'];
                }

                return strcmp($a['siswa']?->nama ?? '', $b['siswa']?->nama ?? '');
            })
            ->values();

        $rankByAnggotaId = [];
        $rankedRows = collect();
        $rankCounter = 1;

        foreach ($sortedForRank as $item) {
            $rank = $item['mapel_dinilai'] > 0 ? $rankCounter++ : null;
            $item['peringkat'] = $rank;
            $rankByAnggotaId[$item['anggota']->id] = $rank;
            $rankedRows->push($item);
        }

        $legerRows = $rows->map(function ($item) use ($rankByAnggotaId) {
            $item['peringkat'] = $rankByAnggotaId[$item['anggota']->id] ?? null;

            return $item;
        });

        return [
            'pembelajarans' => $pembelajarans,
            'legerRows' => $legerRows,
            'rankedRows' => $rankedRows,
        ];
    }
}
