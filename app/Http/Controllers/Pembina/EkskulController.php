<?php

namespace App\Http\Controllers\Pembina;

use App\Http\Controllers\Controller;
use App\Models\AnggotaRombel;
use App\Models\Ekstrakurikuler;
use App\Models\NilaiEkskul;
use App\Models\Rombel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EkskulController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdminOrKepsek = $user->hasRole(['admin', 'kepsek']);
        $gtkId = $user->gtk?->id;

        $ekskulsQuery = Ekstrakurikuler::orderBy('nama');
        if (! $isAdminOrKepsek && $gtkId) {
            $assigned = (clone $ekskulsQuery)->where('pembina_gtk_id', $gtkId)->get();
            $ekskuls = $assigned->isNotEmpty() ? $assigned : $ekskulsQuery->get();
        } else {
            $ekskuls = $ekskulsQuery->get();
        }

        $rombels = Rombel::reguler()->orderBy('tingkat_pendidikan_id')->orderBy('nama')->get();

        $selectedEkskulId = $request->integer('ekstrakurikuler_id') ?: ($ekskuls->first()?->id ?? 0);
        $selectedEkskul = $ekskuls->firstWhere('id', $selectedEkskulId);

        $ekskulRombel = ($selectedEkskul && $selectedEkskul->rombongan_belajar_id)
            ? Rombel::where('rombongan_belajar_id', $selectedEkskul->rombongan_belajar_id)->first()
            : null;

        // Jika ada rombel ekskul dari Dapodik, default tampilkan peserta ekskul Dapodik (rombel_id = 'ekskul')
        $requestedRombel = $request->string('rombel_id')->toString();
        if ($requestedRombel === '' && $ekskulRombel) {
            $requestedRombel = 'ekskul';
        } elseif ($requestedRombel === '' && $rombels->isNotEmpty()) {
            $requestedRombel = (string) $rombels->first()->id;
        }

        $selectedRombel = ($requestedRombel !== 'ekskul' && is_numeric($requestedRombel))
            ? $rombels->firstWhere('id', (int) $requestedRombel)
            : null;

        $studentRows = collect();
        $nilaiMap = collect();

        if ($selectedEkskul) {
            $sourceAnggota = collect();

            if ($requestedRombel === 'ekskul' && $ekskulRombel) {
                $ekskulRombel->load('anggotaRombels.siswa');
                $sourceAnggota = $ekskulRombel->anggotaRombels;
            } elseif ($selectedRombel) {
                $selectedRombel->load('anggotaRombels.siswa');
                $sourceAnggota = $selectedRombel->anggotaRombels;
            }

            // Pastikan NilaiEkskul selalu disimpan ke AnggotaRombel kelas Reguler siswa agar muncul di Raport
            $siswaIds = $sourceAnggota->pluck('siswa_id')->filter()->unique()->values();
            $regulerAnggotaBySiswa = AnggotaRombel::with('rombel')
                ->whereIn('siswa_id', $siswaIds)
                ->whereHas('rombel', fn ($q) => $q->where('jenis_rombel', 'reguler'))
                ->get()
                ->keyBy('siswa_id');

            $studentRows = $sourceAnggota
                ->map(function (AnggotaRombel $item) use ($regulerAnggotaBySiswa) {
                    $targetAnggota = $regulerAnggotaBySiswa->get($item->siswa_id) ?? $item;

                    return [
                        'target_anggota_id' => $targetAnggota->id,
                        'siswa' => $item->siswa,
                        'kelas_nama' => $targetAnggota->rombel?->display_nama ?? '-',
                    ];
                })
                ->sortBy(fn ($r) => $r['siswa']?->nama ?? '')
                ->values();

            $targetIds = $studentRows->pluck('target_anggota_id')->unique()->values();
            $nilaiMap = NilaiEkskul::where('ekstrakurikuler_id', $selectedEkskul->id)
                ->whereIn('anggota_rombel_id', $targetIds)
                ->get()
                ->keyBy('anggota_rombel_id');
        }

        return view('pembina.ekskul.index', [
            'ekskuls' => $ekskuls,
            'rombels' => $rombels,
            'ekskulRombel' => $ekskulRombel,
            'requestedRombel' => $requestedRombel,
            'selectedEkskul' => $selectedEkskul,
            'selectedRombel' => $selectedRombel,
            'studentRows' => $studentRows,
            'nilaiMap' => $nilaiMap,
        ]);
    }

    public function storeEkskul(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
        ]);

        $ekskul = Ekstrakurikuler::firstOrCreate(
            ['nama' => trim($validated['nama'])],
            ['pembina_gtk_id' => $request->user()->gtk?->id]
        );

        return redirect()
            ->route('pembina.ekskul.index', ['ekstrakurikuler_id' => $ekskul->id])
            ->with('success', "Ekstrakurikuler {$ekskul->nama} siap dinilai.");
    }

    public function saveNilai(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ekstrakurikuler_id' => ['required', 'exists:ekstrakurikulers,id'],
            'nilai' => ['required', 'array'],
        ]);

        $ekskulId = (int) $validated['ekstrakurikuler_id'];

        foreach ($validated['nilai'] as $anggotaId => $item) {
            $anggotaId = (int) $anggotaId;
            if (! AnggotaRombel::where('id', $anggotaId)->exists()) {
                continue;
            }

            $predikat = trim((string) ($item['predikat'] ?? ''));
            $keterangan = trim((string) ($item['keterangan'] ?? ''));

            if ($predikat === '') {
                NilaiEkskul::where('ekstrakurikuler_id', $ekskulId)
                    ->where('anggota_rombel_id', $anggotaId)
                    ->delete();
                continue;
            }

            NilaiEkskul::updateOrCreate(
                [
                    'ekstrakurikuler_id' => $ekskulId,
                    'anggota_rombel_id' => $anggotaId,
                ],
                [
                    'predikat' => $predikat,
                    'keterangan' => $keterangan !== '' ? $keterangan : null,
                ]
            );
        }

        return back()->with('success', 'Nilai ekstrakurikuler berhasil disimpan.');
    }
}
