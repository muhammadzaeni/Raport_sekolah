<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnggotaRombel;
use App\Models\Gtk;
use App\Models\MappingRapor;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\Rombel;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AkademikController extends Controller
{
    public function rombel(Request $request): View
    {
        $tingkat = $request->string('tingkat')->toString();
        $jenis = $request->string('jenis')->toString();
        $showAll = $request->boolean('tampil');
        $hasFilter = in_array($tingkat, ['10', '11', '12'], true)
            || in_array($jenis, ['reguler', 'matpel_pilihan', 'ekskul'], true)
            || $showAll
            || session()->has('open_rombel_id');

        $allRombels = Rombel::orderBy('tingkat_pendidikan_id')
            ->orderBy('nama')
            ->get();

        $rombels = collect();
        if ($hasFilter) {
            $rombels = Rombel::with([
                'waliKelas',
                'tahunAjaran',
                'anggotaRombels' => fn ($q) => $q->with('siswa')->orderBy('id'),
            ])
                ->withCount(['anggotaRombels', 'pembelajarans'])
                ->when(in_array($tingkat, ['10', '11', '12'], true), fn ($q) => $q->where('tingkat_pendidikan_id', $tingkat))
                ->when(in_array($jenis, ['reguler', 'matpel_pilihan', 'ekskul'], true), fn ($q) => $q->where('jenis_rombel', $jenis))
                ->orderBy('tingkat_pendidikan_id')
                ->orderBy('nama')
                ->get();
        }

        return view('admin.akademik.rombel', [
            'rombels' => $rombels,
            'allRombels' => $allRombels,
            'hasFilter' => $hasFilter,
            'tingkat' => $tingkat,
            'jenis' => $jenis,
            'showAll' => $showAll,
            'gtks' => Gtk::orderBy('nama')->get(),
            'siswas' => Siswa::orderBy('nama')->get(),
        ]);
    }

    public function addAnggotaRombel(Request $request, Rombel $rombel): RedirectResponse
    {
        $validated = $request->validate([
            'siswa_id' => ['required', 'exists:siswas,id'],
        ]);

        AnggotaRombel::firstOrCreate(
            [
                'rombel_id' => $rombel->id,
                'siswa_id' => $validated['siswa_id'],
            ],
            [
                'anggota_rombel_id' => 'lokal-ar-'.Str::uuid(),
            ]
        );

        return back()
            ->with('open_rombel_id', $rombel->id)
            ->with('success', "Siswa berhasil ditambahkan ke kelas {$rombel->nama}.");
    }

    public function moveAnggotaRombel(Request $request, AnggotaRombel $anggotaRombel): RedirectResponse
    {
        $validated = $request->validate([
            'target_rombel_id' => ['required', 'exists:rombels,id'],
        ]);

        $sourceRombelId = $anggotaRombel->rombel_id;
        $targetRombelId = (int) $validated['target_rombel_id'];

        if ($targetRombelId === $sourceRombelId) {
            return back()
                ->with('open_rombel_id', $sourceRombelId)
                ->with('error', 'Kelas tujuan sama dengan kelas saat ini.');
        }

        $targetRombel = Rombel::findOrFail($targetRombelId);
        $alreadyInTarget = AnggotaRombel::where('rombel_id', $targetRombelId)
            ->where('siswa_id', $anggotaRombel->siswa_id)
            ->exists();

        if ($alreadyInTarget) {
            return back()
                ->with('open_rombel_id', $sourceRombelId)
                ->with('error', "Siswa {$anggotaRombel->siswa?->nama} sudah terdaftar di kelas {$targetRombel->nama}.");
        }

        $namaSiswa = $anggotaRombel->siswa?->nama ?? 'Siswa';
        $anggotaRombel->update(['rombel_id' => $targetRombelId]);

        return back()
            ->with('open_rombel_id', $sourceRombelId)
            ->with('success', "{$namaSiswa} berhasil dipindahkan ke kelas {$targetRombel->nama}.");
    }

    public function removeAnggotaRombel(AnggotaRombel $anggotaRombel): RedirectResponse
    {
        $rombelId = $anggotaRombel->rombel_id;
        $namaSiswa = $anggotaRombel->siswa?->nama ?? 'Siswa';
        $namaRombel = $anggotaRombel->rombel?->nama ?? '';

        $anggotaRombel->delete();

        return back()
            ->with('open_rombel_id', $rombelId)
            ->with('success', "{$namaSiswa} berhasil dihapus dari kelas {$namaRombel}.");
    }

    public function storeManualSiswa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'rombel_id' => ['required', 'exists:rombels,id'],
            'nisn' => ['nullable', 'string', 'max:30'],
            'nipd' => ['nullable', 'string', 'max:30'],
            'alamat_jalan' => ['nullable', 'string', 'max:255'],
            'nama_ayah' => ['nullable', 'string', 'max:150'],
            'nama_ibu' => ['nullable', 'string', 'max:150'],
            'pekerjaan_ortu' => ['nullable', 'string', 'max:150'],
        ]);

        $rombel = Rombel::findOrFail((int) $validated['rombel_id']);

        DB::transaction(function () use ($validated, $rombel) {
            $siswa = Siswa::create([
                'peserta_didik_id' => 'lokal-pd-'.Str::uuid(),
                'nisn' => trim((string) ($validated['nisn'] ?? '')) ?: null,
                'nipd' => trim((string) ($validated['nipd'] ?? '')) ?: null,
                'nama' => trim($validated['nama']),
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'alamat_jalan' => trim((string) ($validated['alamat_jalan'] ?? '')) ?: null,
                'nama_ayah' => trim((string) ($validated['nama_ayah'] ?? '')) ?: null,
                'nama_ibu' => trim((string) ($validated['nama_ibu'] ?? '')) ?: null,
                'pekerjaan_ortu' => trim((string) ($validated['pekerjaan_ortu'] ?? '')) ?: null,
            ]);

            AnggotaRombel::create([
                'anggota_rombel_id' => 'lokal-ar-'.Str::uuid(),
                'rombel_id' => $rombel->id,
                'siswa_id' => $siswa->id,
            ]);
        });

        return back()->with('success', "Siswa {$validated['nama']} berhasil ditambahkan secara manual ke kelas {$rombel->nama}.");
    }

    public function pembelajaran(Request $request): View
    {
        // Pastikan akun guru/walas/pembina yang dibuat manual sebelum perbaikan ini juga memiliki record GTK
        $manualGtkUsers = User::whereNull('ptk_id')
            ->whereHas('roles', fn ($q) => $q->whereIn('slug', ['guru', 'walas', 'pembina', 'bk', 'kepsek']))
            ->get();

        foreach ($manualGtkUsers as $manualUser) {
            Gtk::ensureForUser($manualUser);
        }

        $tingkat = $request->string('tingkat')->toString();
        $rombelId = $request->integer('rombel_id');

        $query = Pembelajaran::with(['rombel', 'mataPelajaran', 'gtk'])
            ->when(in_array($tingkat, ['10', '11', '12'], true), function ($q) use ($tingkat) {
                $q->whereHas('rombel', fn ($r) => $r->where('tingkat_pendidikan_id', $tingkat));
            })
            ->when($rombelId > 0, fn ($q) => $q->where('rombel_id', $rombelId));

        $perPage = $this->resolvePerPage($request, (clone $query)->count());

        return view('admin.akademik.pembelajaran', [
            'pembelajarans' => $query->orderBy('rombel_id')->orderBy('id')->paginate($perPage)->withQueryString(),
            'rombels' => Rombel::orderBy('tingkat_pendidikan_id')->orderBy('nama')->get(),
            'mapels' => MataPelajaran::orderBy('urutan')->orderBy('nama')->get(),
            'gtks' => Gtk::orderBy('nama')->get(),
            'tingkat' => $tingkat,
            'rombelId' => $rombelId,
        ]);
    }

    public function storePembelajaran(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tingkat' => ['required', 'in:10,11,12'],
            'gtk_id' => ['required', 'exists:gtks,id'],
            'mata_pelajaran_id' => ['nullable', 'string'],
            'nama_mapel_baru' => ['nullable', 'string', 'max:120'],
            'kelompok' => ['nullable', 'in:Mata Pelajaran Wajib,Mata Pelajaran Pilihan,Muatan Lokal'],
            'kkp' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        if (($validated['mata_pelajaran_id'] ?? '') === '__new__' || blank($validated['mata_pelajaran_id'] ?? null)) {
            $namaBaru = trim((string) ($validated['nama_mapel_baru'] ?? ''));
            if ($namaBaru === '') {
                return back()->withInput()->with('error', 'Pilih mata pelajaran atau isi nama mata pelajaran baru.');
            }

            $mapel = MataPelajaran::firstOrCreate(
                ['nama' => $namaBaru],
                [
                    'mata_pelajaran_id' => 'lokal-'.Str::slug($namaBaru),
                    'kelompok' => $validated['kelompok'] ?: 'Muatan Lokal',
                    'urutan' => (MataPelajaran::max('urutan') ?? 0) + 1,
                ]
            );
        } else {
            $mapel = MataPelajaran::findOrFail((int) $validated['mata_pelajaran_id']);
        }

        $targetRombels = Rombel::reguler()
            ->where('tingkat_pendidikan_id', $validated['tingkat'])
            ->get();

        if ($targetRombels->isEmpty()) {
            $targetRombels = Rombel::where('tingkat_pendidikan_id', $validated['tingkat'])
                ->where('jenis_rombel', '!=', 'ekskul')
                ->get();
        }

        $labelTingkat = match ($validated['tingkat']) {
            '10' => 'Kelas X',
            '11' => 'Kelas XI',
            '12' => 'Kelas XII',
        };

        if ($targetRombels->isEmpty()) {
            return back()->withInput()->with('error', "Belum ada rombel kelas pada tingkat {$labelTingkat}.");
        }

        foreach ($targetRombels as $rombel) {
            $existing = Pembelajaran::where('rombel_id', $rombel->id)
                ->where('mata_pelajaran_id', $mapel->id)
                ->first();

            if ($existing) {
                $existing->update([
                    'gtk_id' => $validated['gtk_id'],
                    'kkp' => $validated['kkp'],
                ]);
            } else {
                Pembelajaran::create([
                    'pembelajaran_id' => 'lokal-pemb-'.Str::uuid(),
                    'rombel_id' => $rombel->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'gtk_id' => $validated['gtk_id'],
                    'nama_mapel_dapodik' => $mapel->nama,
                    'kkp' => $validated['kkp'],
                ]);
            }
        }

        return back()->with('success', "Data pembelajaran {$mapel->nama} berhasil ditambahkan/diperbarui untuk {$labelTingkat} ({$targetRombels->count()} kelas).");
    }

    public function destroyPembelajaran(Pembelajaran $pembelajaran): RedirectResponse
    {
        $nama = $pembelajaran->mataPelajaran?->nama ?? 'Pembelajaran';
        $pembelajaran->delete();

        return back()->with('success', "Pembelajaran {$nama} berhasil dihapus.");
    }

    public function mappingRapor(Request $request): View
    {
        $tingkat = $request->string('tingkat')->toString();
        $showAll = $request->boolean('show_all');
        $rows = collect();

        if (in_array($tingkat, ['10', '11', '12'], true)) {
            $existingMappings = MappingRapor::where('tingkat_pendidikan_id', $tingkat)
                ->get()
                ->keyBy('mata_pelajaran_id');

            $mapelIdsFromPembelajaran = Pembelajaran::whereHas('rombel', fn ($q) => $q->where('tingkat_pendidikan_id', $tingkat))
                ->pluck('mata_pelajaran_id')
                ->unique();

            $mapelIds = $mapelIdsFromPembelajaran->merge($existingMappings->keys())->unique();

            $mapelsQuery = MataPelajaran::query();
            if (! $showAll && $mapelIds->isNotEmpty()) {
                $mapelsQuery->whereIn('id', $mapelIds);
            }

            $rows = $mapelsQuery->orderBy('urutan')->orderBy('nama')->get()->map(function (MataPelajaran $mapel, int $idx) use ($existingMappings) {
                $map = $existingMappings->get($mapel->id);

                return [
                    'mapel' => $mapel,
                    'nama_mapel' => $map?->nama_mapel ?? $mapel->nama,
                    'nama_lokal' => $map?->nama_lokal ?? '',
                    'kelompok' => $map?->kelompok ?? MappingRapor::normalizeKelompok($mapel->kelompok),
                    'nomor_urut' => $map?->nomor_urut ?? ($mapel->urutan ?: ($idx + 1)),
                ];
            })->sortBy('nomor_urut')->values();
        }

        return view('admin.akademik.mapping_rapor', [
            'tingkat' => $tingkat,
            'showAll' => $showAll,
            'rows' => $rows,
            'kelompokOptions' => MappingRapor::KELOMPOK_OPTIONS,
        ]);
    }

    public function saveMappingRapor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tingkat' => ['required', 'in:10,11,12'],
            'mappings' => ['required', 'array'],
            'mappings.*.nama_mapel' => ['required', 'string', 'max:150'],
            'mappings.*.nama_lokal' => ['nullable', 'string', 'max:150'],
            'mappings.*.kelompok' => ['required', 'in:Mata Pelajaran Wajib,Mata Pelajaran Pilihan,Muatan Lokal'],
            'mappings.*.nomor_urut' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $tingkat = $validated['tingkat'];

        foreach ($validated['mappings'] as $mapelId => $item) {
            if (! MataPelajaran::where('id', (int) $mapelId)->exists()) {
                continue;
            }

            MappingRapor::updateOrCreate(
                [
                    'tingkat_pendidikan_id' => $tingkat,
                    'mata_pelajaran_id' => (int) $mapelId,
                ],
                [
                    'nama_mapel' => trim($item['nama_mapel']),
                    'nama_lokal' => trim((string) ($item['nama_lokal'] ?? '')) ?: null,
                    'kelompok' => $item['kelompok'],
                    'nomor_urut' => (int) $item['nomor_urut'],
                ]
            );
        }

        $label = match ($tingkat) {
            '10' => 'Kelas X',
            '11' => 'Kelas XI',
            '12' => 'Kelas XII',
        };

        return redirect()
            ->route('admin.akademik.mapping-rapor', ['tingkat' => $tingkat])
            ->with('success', "Data Mapping Raport untuk {$label} berhasil disimpan.");
    }

    public function storeMapelYayasan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kelompok' => ['required', 'in:Umum,Pilihan,Muatan Lokal,Khas Yayasan,Mata Pelajaran Wajib,Mata Pelajaran Pilihan'],
            'rombel_id' => ['required', 'exists:rombels,id'],
            'gtk_id' => ['required', 'exists:gtks,id'],
            'kkp' => ['required', 'integer', 'min:50', 'max:100'],
        ]);

        $mapel = MataPelajaran::firstOrCreate(
            ['nama' => $validated['nama']],
            [
                'mata_pelajaran_id' => 'lokal-'.Str::slug($validated['nama']),
                'kelompok' => $validated['kelompok'],
                'urutan' => (MataPelajaran::max('urutan') ?? 0) + 1,
            ]
        );

        Pembelajaran::create([
            'pembelajaran_id' => 'lokal-pemb-'.Str::uuid(),
            'rombel_id' => $validated['rombel_id'],
            'mata_pelajaran_id' => $mapel->id,
            'gtk_id' => $validated['gtk_id'],
            'nama_mapel_dapodik' => $mapel->nama,
            'kkp' => $validated['kkp'],
        ]);

        return back()->with('success', "Mata pelajaran {$mapel->nama} berhasil ditambahkan ke rombel.");
    }

    public function siswa(Request $request): View
    {
        $q = $request->string('q')->toString();
        $query = Siswa::with('anggotaRombels.rombel')
            ->when($q, fn ($query) => $query->where('nama', 'like', "%{$q}%")->orWhere('nisn', 'like', "%{$q}%"));

        $perPage = $this->resolvePerPage($request, (clone $query)->count());
        $siswas = $query->orderBy('nama')->paginate($perPage)->withQueryString();

        return view('admin.akademik.siswa', compact('siswas', 'q'));
    }

    public function destroySiswa(Siswa $siswa): RedirectResponse
    {
        $nama = $siswa->nama;
        $siswa->delete();

        return back()->with('success', "Data siswa {$nama} berhasil dihapus.");
    }
}
