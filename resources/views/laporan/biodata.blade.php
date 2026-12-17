@extends('layouts.app')

@section('title', 'Cetak Biodata Siswa - Raport SMAS MANBAUL HUDA')
@section('header', 'Cetak Biodata Siswa')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <label class="text-xs font-semibold text-slate-600">Pilih Kelas / Rombel:</label>
            <select name="rombel_id" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-medium">
                @forelse($rombels as $r)
                    <option value="{{ $r->id }}" @selected($selectedRombel?->id === $r->id)>
                        {{ $r->nama }} ({{ $r->anggota_rombels_count }} Siswa)
                    </option>
                @empty
                    <option value="">Belum ada rombel</option>
                @endforelse
            </select>
        </form>

        @if($selectedRombel && $rows->isNotEmpty())
            <a href="{{ route('laporan.biodata.cetak-kelas', $selectedRombel) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                <x-icon name="print" />
                <span>Cetak Biodata Per Kelas ({{ $selectedRombel->nama }})</span>
            </a>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
        @if($selectedRombel)
            <div>
                <h2 class="font-semibold text-slate-800">Daftar Biodata Siswa Kelas {{ $selectedRombel->nama }}</h2>
                <p class="text-xs text-slate-500">Pilih cetak per orang pada baris siswa, atau gunakan tombol di atas untuk mencetak satu kelas sekaligus.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2 w-10">No</th>
                            <th class="px-3 py-2">Nama Siswa</th>
                            <th class="px-3 py-2">NISN / NIPD</th>
                            <th class="px-3 py-2 text-center">L/P</th>
                            <th class="px-3 py-2">Tempat, Tgl Lahir</th>
                            <th class="px-3 py-2">Orang Tua / Wali</th>
                            <th class="px-3 py-2 text-right">Cetak Per Orang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rows as $anggota)
                            @php($s = $anggota->siswa)
                            <tr>
                                <td class="px-3 py-2.5 text-xs text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-2.5 font-medium text-slate-800">{{ $s?->nama ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-xs font-mono text-slate-500">{{ $s?->nisn ?: '-' }} / {{ $s?->nipd ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-center">{{ $s?->jenis_kelamin ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-xs">
                                    {{ $s?->tempat_lahir ?: '-' }}, {{ $s?->tanggal_lahir ? $s->tanggal_lahir->format('d/m/Y') : '-' }}
                                </td>
                                <td class="px-3 py-2.5 text-xs">{{ $s?->nama_ayah ?: ($s?->nama_ibu ?: ($s?->nama_wali ?: '-')) }}</td>
                                <td class="px-3 py-2.5 text-right">
                                    <a href="{{ route('laporan.biodata.cetak-siswa', $anggota) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-medium">
                                        <x-icon name="id-card" class="w-3.5 h-3.5" />
                                        <span>Cetak Biodata</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-6 text-center text-slate-400">Belum ada siswa di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-8 text-center text-slate-400 text-sm">Belum ada data rombel.</div>
        @endif
    </div>
</div>
@endsection
