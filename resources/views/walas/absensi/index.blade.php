@extends('layouts.app')

@section('title', 'Absensi Siswa - Raport SMAS MANBAUL HUDA')
@section('header', 'Absensi Siswa (Wali Kelas)')

@section('content')
@forelse($rombels as $rombel)
<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-slate-800">Absensi Rombel {{ $rombel->nama }} (Fase {{ $rombel->fase }})</h2>
            <p class="text-xs text-slate-500">Isi manual jumlah ketidakhadiran (Sakit, Izin, Tanpa Keterangan) atau gunakan Download &amp; Import Template Excel.</p>
        </div>
        <a href="{{ route('walas.absensi.template', $rombel) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
            <x-icon name="download" class="w-3.5 h-3.5" />
            <span>Download Template Absensi</span>
        </a>
    </div>

    <form action="{{ route('walas.absensi.import', $rombel) }}" method="POST" enctype="multipart/form-data"
          class="flex flex-wrap items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg p-3">
        @csrf
        <span class="text-xs font-medium text-slate-700">Import Template Absensi (.xlsx/.csv):</span>
        <input type="file" name="file" accept=".xlsx,.csv" required
               class="flex-1 min-w-[200px] rounded border border-slate-300 px-2.5 py-1 text-xs bg-white">
        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold">
            <x-icon name="upload" class="w-3.5 h-3.5" />
            <span>Import Absensi</span>
        </button>
    </form>

    <form action="{{ route('walas.absensi.save', $rombel) }}" method="POST" class="space-y-4">
        @csrf
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2 w-10">No</th>
                        <th class="px-3 py-2">Nama Siswa</th>
                        <th class="px-3 py-2 text-center w-28">Sakit</th>
                        <th class="px-3 py-2 text-center w-28">Izin</th>
                        <th class="px-3 py-2 text-center w-36">Tanpa Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rombel->anggotaRombels->sortBy(fn ($a) => $a->siswa?->nama ?? '') as $anggota)
                        @php($cw = $anggota->catatanWalas)
                        <tr>
                            <td class="px-3 py-2.5 text-xs text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-medium text-slate-800">{{ $anggota->siswa?->nama ?? '-' }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $anggota->siswa?->nisn ?: '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <input type="number" min="0" name="absensi[{{ $anggota->id }}][sakit]" value="{{ $cw?->sakit ?? 0 }}"
                                       class="w-20 rounded border border-slate-300 px-2 py-1.5 text-xs text-center">
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <input type="number" min="0" name="absensi[{{ $anggota->id }}][izin]" value="{{ $cw?->izin ?? 0 }}"
                                       class="w-20 rounded border border-slate-300 px-2 py-1.5 text-xs text-center">
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <input type="number" min="0" name="absensi[{{ $anggota->id }}][tanpa_keterangan]" value="{{ $cw?->tanpa_keterangan ?? 0 }}"
                                       class="w-20 rounded border border-slate-300 px-2 py-1.5 text-xs text-center">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold">
                <x-icon name="save" />
                <span>Simpan Absensi Kelas {{ $rombel->nama }}</span>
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
