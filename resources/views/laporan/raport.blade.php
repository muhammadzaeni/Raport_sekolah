@extends('layouts.app')

@section('title', 'Cetak Nilai Raport - Raport SMAS MANBAUL HUDA')
@section('header', 'Cetak Nilai Raport')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <label class="text-xs font-semibold text-slate-600">Pilih Kelas / Rombel:</label>
            <select name="rombel_id" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-medium">
                @forelse($rombels as $r)
                    <option value="{{ $r->id }}" @selected($selectedRombel?->id === $r->id)>
                        {{ $r->nama }} ({{ $r->anggota_rombels_count }} Siswa) &mdash; Walas: {{ $r->waliKelas?->nama_lengkap ?? '-' }}
                    </option>
                @empty
                    <option value="">Belum ada rombel</option>
                @endforelse
            </select>
        </form>

        @if($selectedRombel && $rows->isNotEmpty())
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('walas.rapor.cetak-kelas', $selectedRombel) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold">
                    <x-icon name="print" />
                    <span>Cetak Nilai Per Kelas ({{ $selectedRombel->nama }})</span>
                </a>
                <a href="{{ route('walas.rapor.cetak-full-kelas', $selectedRombel) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                    <x-icon name="document" />
                    <span>Cetak Raport Full Per Kelas</span>
                </a>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
        @if($selectedRombel)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-slate-800">Daftar Siswa Kelas {{ $selectedRombel->nama }}</h2>
                    <p class="text-xs text-slate-500">Wali Kelas: {{ $selectedRombel->waliKelas?->nama_lengkap ?? '-' }} &bull; Menampilkan nilai dari Guru Mapel dan catatan dari Wali Kelas (hanya cetak).</p>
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
                            <th class="px-3 py-2 text-center">Absensi (S/I/A)</th>
                            <th class="px-3 py-2 text-center">Catatan Walas</th>
                            <th class="px-3 py-2 text-right">Cetak Per Orang</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rows as $anggota)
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
                                <td class="px-3 py-2.5 text-center text-xs">
                                    @if($cw)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-medium">Sudah Diisi</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">Belum</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right space-x-1">
                                    <a href="{{ route('walas.rapor.cetak', $anggota) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-medium">
                                        <x-icon name="print" class="w-3.5 h-3.5" />
                                        <span>Nilai</span>
                                    </a>
                                    <a href="{{ route('walas.rapor.cetak-full', $anggota) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-medium">
                                        <x-icon name="document" class="w-3.5 h-3.5" />
                                        <span>Full Raport</span>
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
