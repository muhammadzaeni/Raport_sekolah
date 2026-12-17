@extends('layouts.app')

@section('title', 'Cetak Raport Wali Kelas - Raport SMAS MANBAUL HUDA')
@section('header', 'Cetak Raport, Biodata & Ranking (Wali Kelas)')

@section('content')
@forelse($rombels as $rombel)
@php($totalMapel = $rombel->pembelajarans->count())
<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-slate-800">Rombel {{ $rombel->nama }} (Fase {{ $rombel->fase }})</h2>
            <p class="text-xs text-slate-500">Wali Kelas: {{ $rombel->waliKelas?->nama_lengkap ?? '-' }} &bull; {{ $rombel->anggotaRombels->count() }} Siswa</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('walas.rapor.cetak-ranking', $rombel) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-semibold">
                <x-icon name="trophy" class="w-3.5 h-3.5" />
                <span>Cetak Ranking Kelas</span>
            </a>
            <a href="{{ route('walas.rapor.cetak-biodata-kelas', $rombel) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-700 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold">
                <x-icon name="id-card" class="w-3.5 h-3.5" />
                <span>Cetak Biodata Semua</span>
            </a>
            <a href="{{ route('walas.rapor.cetak-kelas', $rombel) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-semibold">
                <x-icon name="print" class="w-3.5 h-3.5" />
                <span>Cetak Nilai Semua</span>
            </a>
            <a href="{{ route('walas.rapor.cetak-full-kelas', $rombel) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
                <x-icon name="document" class="w-3.5 h-3.5" />
                <span>Cetak Raport Full Semua</span>
            </a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-2 w-10">No</th>
                    <th class="px-3 py-2">Nama Siswa</th>
                    <th class="px-3 py-2">NISN / NIPD</th>
                    <th class="px-3 py-2 text-center">Mapel Dinilai</th>
                    <th class="px-3 py-2 text-center">S / I / A</th>
                    <th class="px-3 py-2 text-right">Cetak Per Orang</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($rombel->anggotaRombels->sortBy(fn ($a) => $a->siswa?->nama ?? '') as $anggota)
                    @php($cw = $anggota->catatanWalas)
                    <tr>
                        <td class="px-3 py-2.5 text-xs text-slate-500">{{ $loop->iteration }}</td>
                        <td class="px-3 py-2.5 font-medium text-slate-800">{{ $anggota->siswa?->nama ?? '-' }}</td>
                        <td class="px-3 py-2.5 text-xs font-mono text-slate-500">{{ $anggota->siswa?->nisn ?: '-' }} / {{ $anggota->siswa?->nipd ?: '-' }}</td>
                        <td class="px-3 py-2.5 text-center text-xs">
                            <span class="px-2 py-0.5 rounded-full font-semibold {{ $totalMapel > 0 && $anggota->nilais->count() >= $totalMapel ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $anggota->nilais->count() }} / {{ $totalMapel }}
                            </span>
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-mono">
                            {{ $cw?->sakit ?? 0 }} / {{ $cw?->izin ?? 0 }} / {{ $cw?->tanpa_keterangan ?? 0 }}
                        </td>
                        <td class="px-3 py-2.5 text-right space-x-1 whitespace-nowrap">
                            <a href="{{ route('walas.rapor.cetak-biodata-siswa', $anggota) }}" target="_blank"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-700 hover:bg-slate-800 text-white rounded-lg text-xs font-medium">
                                <x-icon name="id-card" class="w-3.5 h-3.5" />
                                <span>Biodata</span>
                            </a>
                            <a href="{{ route('walas.rapor.cetak', $anggota) }}" target="_blank"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-medium">
                                <x-icon name="print" class="w-3.5 h-3.5" />
                                <span>Nilai</span>
                            </a>
                            <a href="{{ route('walas.rapor.cetak-full', $anggota) }}" target="_blank"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-medium">
                                <x-icon name="document" class="w-3.5 h-3.5" />
                                <span>Raport Full</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@empty
<div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
    Belum ada rombel perwalian yang terdaftar untuk akun Anda.
</div>
@endforelse
@endsection
