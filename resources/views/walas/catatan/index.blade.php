@extends('layouts.app')

@section('title', 'Catatan Wali Kelas - Raport SMAS MANBAUL HUDA')
@section('header', 'Catatan Wali Kelas & Status Kenaikan')

@section('content')
@forelse($rombels as $rombel)
<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-slate-800">Catatan Wali Kelas {{ $rombel->nama }} (Fase {{ $rombel->fase }})</h2>
            <p class="text-xs text-slate-500">Nilai ekstrakurikuler otomatis diambil dari isian Pembina Ekstrakurikuler.</p>
        </div>
        <a href="{{ route('walas.catatan.template', $rombel) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
            <x-icon name="download" class="w-3.5 h-3.5" />
            <span>Download Template Catatan Walas</span>
        </a>
    </div>

    <form action="{{ route('walas.catatan.import', $rombel) }}" method="POST" enctype="multipart/form-data"
          class="flex flex-wrap items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg p-3">
        @csrf
        <span class="text-xs font-medium text-slate-700">Import Template Catatan Walas (.xlsx/.csv):</span>
        <input type="file" name="file" accept=".xlsx,.csv" required
               class="flex-1 min-w-[200px] rounded border border-slate-300 px-2.5 py-1 text-xs bg-white">
        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold">
            <x-icon name="upload" class="w-3.5 h-3.5" />
            <span>Import Catatan Walas</span>
        </button>
    </form>

    <form action="{{ route('walas.catatan.save', $rombel) }}" method="POST" class="space-y-4">
        @csrf
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2 w-10">No</th>
                        <th class="px-3 py-2">Siswa</th>
                        <th class="px-3 py-2">Catatan Wali Kelas</th>
                        <th class="px-3 py-2 w-44">Status Naik / Lulus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rombel->anggotaRombels->sortBy(fn ($a) => $a->siswa?->nama ?? '') as $anggota)
                        @php($cw = $anggota->catatanWalas)
                        <tr class="align-top">
                            <td class="px-3 py-3 text-xs text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3">
                                <div class="font-medium text-slate-800">{{ $anggota->siswa?->nama ?? '-' }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $anggota->siswa?->nisn ?: '-' }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <textarea rows="2" name="catatan[{{ $anggota->id }}][catatan]" placeholder="Catatan perkembangan siswa..."
                                          class="w-full min-w-[260px] rounded border border-slate-300 px-2.5 py-1.5 text-xs">{{ $cw?->catatan }}</textarea>
                            </td>
                            <td class="px-3 py-3">
                                <select name="catatan[{{ $anggota->id }}][status_naik_kelas]" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                    @foreach(['Belum Ditentukan', 'Naik Kelas', 'Tinggal Kelas', 'Lulus', 'Tidak Lulus'] as $st)
                                        <option value="{{ $st }}" @selected(($cw?->status_naik_kelas ?? 'Belum Ditentukan') === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold">
                <x-icon name="save" />
                <span>Simpan Catatan Kelas {{ $rombel->nama }}</span>
            </button>
        </div>
    </form>
</div>
@empty
<div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
    Belum ada rombel perwalian yang terdaftar untuk akun Anda.
</div>
@endforelse
@endsection
