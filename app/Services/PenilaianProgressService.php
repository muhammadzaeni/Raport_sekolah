<?php

namespace App\Services;

use App\Models\DapodikSetting;
use App\Models\Gtk;
use App\Models\Pembelajaran;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Support\Collection;

class PenilaianProgressService
{
    /**
     * Ambil daftar pembelajaran dengan hitungan siswa rombel dan nilai terisi yang valid.
     */
    public function queryPembelajaransWithProgress(?int $gtkId = null, ?string $tingkat = null, ?int $rombelId = null): Collection
    {
        $query = Pembelajaran::with(['rombel.waliKelas', 'mataPelajaran', 'gtk'])
            ->whereHas('rombel', fn ($r) => $r->whereIn('jenis_rombel', ['reguler', 'matpel_pilihan']))
            ->withCount([
                'tujuanPembelajarans',
                'nilais as filled_nilais_count' => function ($q) {
                    $q->whereNotNull('nilai_akhir')
                        ->whereHas('anggotaRombel', fn ($ar) => $ar->whereColumn('anggota_rombels.rombel_id', 'pembelajarans.rombel_id'));
                },
            ])
            ->when($gtkId !== null, fn ($q) => $q->where('gtk_id', $gtkId))
            ->when(in_array($tingkat, ['10', '11', '12'], true), function ($q) use ($tingkat) {
                $q->whereHas('rombel', fn ($r) => $r->where('tingkat_pendidikan_id', $tingkat));
            })
            ->when($rombelId !== null && $rombelId > 0, fn ($q) => $q->where('rombel_id', $rombelId));

        $pembelajarans = $query->orderBy('rombel_id')->orderBy('id')->get();

        // Preload jumlah anggota rombel per rombel
        $rombelCounts = Rombel::withCount('anggotaRombels')->pluck('anggota_rombels_count', 'id');

        return $pembelajarans->map(function (Pembelajaran $pemb) use ($rombelCounts) {
            $totalSiswa = (int) ($rombelCounts[$pemb->rombel_id] ?? 0);
            $dinilai = min($totalSiswa, (int) ($pemb->filled_nilais_count ?? 0));
            $persen = $totalSiswa > 0 ? (int) round(($dinilai / $totalSiswa) * 100) : 0;

            if ($totalSiswa === 0) {
                $status = 'Belum Ada Siswa';
                $isComplete = true;
            } elseif ($dinilai >= $totalSiswa) {
                $status = 'Lengkap';
                $isComplete = true;
            } elseif ($dinilai > 0) {
                $status = 'Sebagian';
                $isComplete = false;
            } else {
                $status = 'Belum Diisi';
                $isComplete = false;
            }

            $pemb->setAttribute('total_siswa', $totalSiswa);
            $pemb->setAttribute('dinilai_count', $dinilai);
            $pemb->setAttribute('progres_persen', $persen);
            $pemb->setAttribute('status_label', $status);
            $pemb->setAttribute('is_complete', $isComplete);

            return $pemb;
        });
    }

    /**
     * Ringkasan progres pengerjaan untuk satu guru mapel (berdasarkan GTK).
     */
    public function summarizeGuruProgress(Collection $pembelajarans): array
    {
        $totalMapel = $pembelajarans->count();
        $mapelLengkap = $pembelajarans->where('is_complete', true)->count();
        $targetNilai = $pembelajarans->sum('total_siswa');
        $terisiNilai = $pembelajarans->sum('dinilai_count');
        $persen = $targetNilai > 0 ? (int) round(($terisiNilai / $targetNilai) * 100) : ($totalMapel > 0 ? 100 : 0);

        return [
            'total_mapel' => $totalMapel,
            'mapel_lengkap' => $mapelLengkap,
            'mapel_belum' => max(0, $totalMapel - $mapelLengkap),
            'target_nilai' => $targetNilai,
            'terisi_nilai' => $terisiNilai,
            'persen' => $persen,
        ];
    }

    /**
     * Ringkasan progres pengerjaan semua guru mapel (untuk Admin/Kepsek).
     */
    public function getAllGuruProgress(Collection $allPembelajarans): Collection
    {
        $gtks = Gtk::with('user')->orderBy('nama')->get();

        return $gtks->map(function (Gtk $gtk) use ($allPembelajarans) {
            $items = $allPembelajarans->where('gtk_id', $gtk->id)->values();
            if ($items->isEmpty()) {
                return null;
            }

            $summary = $this->summarizeGuruProgress($items);

            return [
                'gtk' => $gtk,
                'username' => $gtk->user?->username,
                'summary' => $summary,
            ];
        })->filter()->values();
    }

    /**
     * Progres wali kelas per rombel (absensi/catatan walas + kelengkapan mapel di kelas tersebut).
     */
    public function getWalasProgress(?int $waliKelasGtkId = null, ?Collection $allPembelajarans = null): Collection
    {
        $allPembelajarans ??= $this->queryPembelajaransWithProgress();

        $rombels = Rombel::reguler()
            ->with(['waliKelas.user'])
            ->withCount([
                'anggotaRombels',
                'anggotaRombels as catatan_terisi_count' => fn ($q) => $q->has('catatanWalas'),
            ])
            ->when($waliKelasGtkId !== null, fn ($q) => $q->where('wali_kelas_gtk_id', $waliKelasGtkId))
            ->orderBy('tingkat_pendidikan_id')
            ->orderBy('nama')
            ->get();

        return $rombels->map(function (Rombel $rombel) use ($allPembelajarans) {
            $totalSiswa = (int) $rombel->anggota_rombels_count;
            $catatanTerisi = min($totalSiswa, (int) $rombel->catatan_terisi_count);
            $persenWalas = $totalSiswa > 0 ? (int) round(($catatanTerisi / $totalSiswa) * 100) : 0;

            $mapels = $allPembelajarans->where('rombel_id', $rombel->id)->values();
            $mapelSummary = $this->summarizeGuruProgress($mapels);

            return [
                'rombel' => $rombel,
                'total_siswa' => $totalSiswa,
                'catatan_terisi' => $catatanTerisi,
                'persen_walas' => $persenWalas,
                'mapels' => $mapels,
                'mapel_summary' => $mapelSummary,
            ];
        });
    }

    /**
     * Cek warning H-5 berdasarkan tanggal_rapor di DapodikSetting untuk user yang sedang login.
     */
    public function getH5WarningForUser(User $user, ?DapodikSetting $setting = null): array
    {
        $setting ??= DapodikSetting::current();

        if (! $user->hasRole(['admin', 'kepsek', 'guru', 'walas'])) {
            return ['active' => false, 'has_deadline' => (bool) $setting->tanggal_rapor];
        }

        if (! $setting->tanggal_rapor) {
            return [
                'active' => false,
                'has_deadline' => false,
                'days_remaining' => null,
            ];
        }

        $today = now()->startOfDay();
        $raporDate = $setting->tanggal_rapor->copy()->startOfDay();
        $daysRemaining = (int) $today->diffInDays($raporDate, false);

        if ($daysRemaining > 5) {
            return [
                'active' => false,
                'has_deadline' => true,
                'days_remaining' => $daysRemaining,
                'tanggal_rapor' => $raporDate->format('d/m/Y'),
            ];
        }

        $isAdminOrKepsek = $user->hasRole(['admin', 'kepsek']);
        $gtkId = $user->gtk?->id;

        if ($isAdminOrKepsek) {
            $pembelajarans = $this->queryPembelajaransWithProgress();
            $incompleteMapel = $pembelajarans->where('is_complete', false)->count();
            $incompleteWalas = 0;
        } else {
            $pembelajarans = ($user->hasRole('guru') && $gtkId)
                ? $this->queryPembelajaransWithProgress($gtkId)
                : collect();
            $incompleteMapel = $pembelajarans->where('is_complete', false)->count();

            $incompleteWalas = 0;
            if ($user->hasRole('walas') && $gtkId) {
                $walasRows = $this->getWalasProgress($gtkId);
                $incompleteWalas = $walasRows->filter(fn ($row) => $row['mapel_summary']['mapel_belum'] > 0 || ($row['total_siswa'] > 0 && $row['catatan_terisi'] < $row['total_siswa']))->count();
            }
        }

        if ($incompleteMapel === 0 && $incompleteWalas === 0) {
            return [
                'active' => false,
                'has_deadline' => true,
                'days_remaining' => $daysRemaining,
                'tanggal_rapor' => $raporDate->format('d/m/Y'),
            ];
        }

        if ($daysRemaining > 0) {
            $badge = "WARNING H-{$daysRemaining}";
            $headline = "Batas waktu pembagian rapor tinggal {$daysRemaining} hari lagi ({$raporDate->format('d/m/Y')})!";
        } elseif ($daysRemaining === 0) {
            $badge = 'WARNING HARI-H';
            $headline = "Hari ini ({$raporDate->format('d/m/Y')}) adalah tanggal pembagian rapor!";
        } else {
            $late = abs($daysRemaining);
            $badge = "TERLAMBAT H+{$late}";
            $headline = "Tanggal pembagian rapor ({$raporDate->format('d/m/Y')}) sudah lewat {$late} hari!";
        }

        $parts = [];
        if ($incompleteMapel > 0) {
            $parts[] = "{$incompleteMapel} mata pelajaran/kelas nilainya belum terisi lengkap";
        }
        if ($incompleteWalas > 0) {
            $parts[] = "{$incompleteWalas} rombel perwalian belum lengkap nilai/catatan walasnya";
        }

        return [
            'active' => true,
            'has_deadline' => true,
            'days_remaining' => $daysRemaining,
            'tanggal_rapor' => $raporDate->format('d/m/Y'),
            'badge' => $badge,
            'headline' => $headline,
            'detail' => 'Masih terdapat '.implode(' dan ', $parts).'. Segera lengkapi pengisian nilai.',
            'incomplete_mapel' => $incompleteMapel,
            'incomplete_walas' => $incompleteWalas,
        ];
    }
}
