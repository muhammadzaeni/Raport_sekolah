@extends('layouts.app')

@section('title', 'Input Nilai Raport - Raport SMAS MANBAUL HUDA')
@section('header', "Nilai Raport: {$pembelajaran->mataPelajaran->nama} ({$pembelajaran->rombel->nama})")

@section('content')
<div class="space-y-6">
    <!-- Download & Import Template Excel Nilai -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-slate-800">Import Nilai Raport via Excel</h2>
                <p class="text-xs text-slate-500">Template Excel sudah terisi daftar nama siswa kelas <strong>{{ $pembelajaran->rombel->nama }}</strong>.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('guru.tp.index', ['tingkat' => $pembelajaran->rombel->tingkat_pendidikan_id, 'mata_pelajaran_id' => $pembelajaran->mata_pelajaran_id, 'pembelajaran_id' => $pembelajaran->id]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-medium">
                    <x-icon name="map" class="w-3.5 h-3.5" />
                    <span>Kelola di Menu Input Tujuan Pembelajaran</span>
                </a>
                <a href="{{ route('guru.penilaian.template', $pembelajaran) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Download Template Nilai</span>
                </a>
                <a href="{{ route('guru.penilaian.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold">
                    <x-icon name="arrow-left" class="w-3.5 h-3.5" />
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        <form action="{{ route('guru.penilaian.import', $pembelajaran) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 pt-1">
            @csrf
            <input type="file" name="file" accept=".xlsx,.csv" required
                   class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:bg-sky-50 file:text-sky-700 file:font-semibold">
            <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold">
                <x-icon name="upload" class="w-3.5 h-3.5" />
                <span>Import Template Nilai</span>
            </button>
        </form>
    </div>

    <!-- Form Input Nilai Siswa -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-semibold text-slate-800 mb-1">Input Nilai Akhir &amp; Ketercapaian TP Siswa</h2>
        <p class="text-xs text-slate-500 mb-4">
            Kosongkan kolom deskripsi jika ingin sistem membuatkan kalimat capaian kompetensi otomatis dari TP yang dicentang.
        </p>

        <form action="{{ route('guru.penilaian.save', $pembelajaran) }}" method="POST" class="space-y-4">
            @csrf
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2 border-b w-10">No</th>
                            <th class="px-3 py-2 border-b">Siswa</th>
                            <th class="px-3 py-2 border-b w-24">Nilai (0-100)</th>
                            <th class="px-3 py-2 border-b">TP Tercapai &amp; Perlu Bimbingan</th>
                            <th class="px-3 py-2 border-b">Deskripsi Rapor (Opsional Override)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($pembelajaran->rombel->anggotaRombels->sortBy(fn ($a) => $a->siswa?->nama ?? '') as $anggota)
                            @php($n = $nilais->get($anggota->id))
                            <tr class="align-top">
                                <td class="px-3 py-3 text-xs text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-3">
                                    <div class="font-medium text-slate-800">{{ $anggota->siswa->nama }}</div>
                                    <div class="text-xs text-slate-400 font-mono">{{ $anggota->siswa->nisn }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <input type="number" min="0" max="100"
                                           name="nilai[{{ $anggota->id }}][nilai_akhir]"
                                           value="{{ old("nilai.{$anggota->id}.nilai_akhir", $n?->nilai_akhir) }}"
                                           class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm font-semibold text-center">
                                </td>
                                <td class="px-3 py-3 text-xs space-y-2">
                                    @if($pembelajaran->tujuanPembelajarans->isNotEmpty())
                                        <div>
                                            <div class="font-semibold text-emerald-700 mb-1">Tercapai Optimal:</div>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($pembelajaran->tujuanPembelajarans as $tp)
                                                    <label class="inline-flex items-center gap-1 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded">
                                                        <input type="checkbox"
                                                               name="nilai[{{ $anggota->id }}][tp_tercapai][]"
                                                               value="{{ $tp->id }}"
                                                               @checked(in_array($tp->id, $n?->tp_tercapai ?? [], true))>
                                                        <span>{{ $tp->kode_tp }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-amber-700 mb-1">Perlu Bimbingan:</div>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($pembelajaran->tujuanPembelajarans as $tp)
                                                    <label class="inline-flex items-center gap-1 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded">
                                                        <input type="checkbox"
                                                               name="nilai[{{ $anggota->id }}][tp_perlu_bimbingan][]"
                                                               value="{{ $tp->id }}"
                                                               @checked(in_array($tp->id, $n?->tp_perlu_bimbingan ?? [], true))>
                                                        <span>{{ $tp->kode_tp }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-slate-400">Belum ada TP. Tambahkan melalui menu <strong>Input TP</strong>.</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 space-y-1.5">
                                    <textarea rows="2" name="nilai[{{ $anggota->id }}][deskripsi_tercapai]"
                                              placeholder="Deskripsi capaian tertinggi (otomatis jika kosong)"
                                              class="w-full rounded border border-slate-300 px-2.5 py-1 text-xs">{{ $n?->deskripsi_tercapai }}</textarea>
                                    <textarea rows="2" name="nilai[{{ $anggota->id }}][deskripsi_bimbingan]"
                                              placeholder="Deskripsi perlu pendampingan (otomatis jika kosong)"
                                              class="w-full rounded border border-slate-300 px-2.5 py-1 text-xs">{{ $n?->deskripsi_bimbingan }}</textarea>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                    <x-icon name="save" />
                    <span>Simpan Semua Nilai</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
