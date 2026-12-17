@extends('layouts.app')

@section('title', 'Cetak Leger - Raport SMAS MANBAUL HUDA')
@section('header', 'Cetak Leger Nilai Per Kelas')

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

        @if($selectedRombel && $data)
            <a href="{{ route('laporan.leger.cetak', $selectedRombel) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold">
                <x-icon name="print" />
                <span>Cetak Leger ({{ $selectedRombel->nama }})</span>
            </a>
        @endif
    </div>

    @if($selectedRombel && $data)
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <div>
                <h2 class="font-semibold text-slate-800">Leger Nilai Kelas {{ $selectedRombel->nama }}</h2>
                <p class="text-xs text-slate-500">Wali Kelas: {{ $selectedRombel->waliKelas?->nama ?? '-' }} &bull; Tahun Pelajaran {{ $selectedRombel->tahunAjaran?->tahun_ajaran }} ({{ $selectedRombel->tahunAjaran?->semester }})</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border border-slate-200 border-collapse">
                    <thead class="bg-slate-50 text-slate-700">
                        <tr>
                            <th class="border border-slate-200 px-2 py-2 text-center">No</th>
                            <th class="border border-slate-200 px-2 py-2">NISN</th>
                            <th class="border border-slate-200 px-2 py-2 min-w-[170px]">Nama Siswa</th>
                            @foreach($data['pembelajarans'] as $p)
                                <th class="border border-slate-200 px-2 py-2 text-center min-w-[70px]" title="{{ $p->display_nama }}">
                                    {{ \Illuminate\Support\Str::limit($p->display_nama, 18) }}
                                </th>
                            @endforeach
                            <th class="border border-slate-200 px-2 py-2 text-center bg-sky-50">Jumlah</th>
                            <th class="border border-slate-200 px-2 py-2 text-center bg-sky-50">Rata-Rata</th>
                            <th class="border border-slate-200 px-2 py-2 text-center">S</th>
                            <th class="border border-slate-200 px-2 py-2 text-center">I</th>
                            <th class="border border-slate-200 px-2 py-2 text-center">A</th>
                            <th class="border border-slate-200 px-2 py-2 text-center bg-amber-50">Rank</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['legerRows'] as $row)
                            <tr class="hover:bg-slate-50">
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 font-mono">{{ $row['siswa']?->nisn ?: '-' }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 font-medium">{{ $row['siswa']?->nama ?? '-' }}</td>
                                @foreach($data['pembelajarans'] as $p)
                                    <td class="border border-slate-200 px-2 py-1.5 text-center">
                                        {{ $row['scores'][$p->id] ?? '-' }}
                                    </td>
                                @endforeach
                                <td class="border border-slate-200 px-2 py-1.5 text-center font-bold bg-sky-50/40">{{ $row['total_nilai'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center font-semibold bg-sky-50/40">{{ $row['rata_rata'] }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $row['catatan_walas']?->sakit ?? 0 }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $row['catatan_walas']?->izin ?? 0 }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center">{{ $row['catatan_walas']?->tanpa_keterangan ?? 0 }}</td>
                                <td class="border border-slate-200 px-2 py-1.5 text-center font-bold bg-amber-50/40">{{ $row['peringkat'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 9 + $data['pembelajarans']->count() }}" class="px-3 py-6 text-center text-slate-400">Belum ada siswa di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400 text-sm">Belum ada data rombel.</div>
    @endif
</div>
@endsection
