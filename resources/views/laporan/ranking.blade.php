@extends('layouts.app')

@section('title', 'Cetak Ranking Per Kelas - Raport SMAS MANBAUL HUDA')
@section('header', 'Cetak Ranking Per Kelas')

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
            <a href="{{ route('laporan.ranking.cetak', $selectedRombel) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold">
                <x-icon name="print" />
                <span>Cetak Ranking Kelas ({{ $selectedRombel->nama }})</span>
            </a>
        @endif
    </div>

    @if($selectedRombel && $data)
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <div>
                <h2 class="font-semibold text-slate-800">Peringkat Siswa Kelas {{ $selectedRombel->nama }}</h2>
                <p class="text-xs text-slate-500">Wali Kelas: {{ $selectedRombel->waliKelas?->nama ?? '-' }} &bull; Diurutkan berdasarkan jumlah nilai dan rata-rata dari guru mapel.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2 w-20 text-center">Peringkat</th>
                            <th class="px-3 py-2">NISN / NIPD</th>
                            <th class="px-3 py-2">Nama Siswa</th>
                            <th class="px-3 py-2 text-center">L/P</th>
                            <th class="px-3 py-2 text-center">Mapel Dinilai</th>
                            <th class="px-3 py-2 text-center">Jumlah Nilai</th>
                            <th class="px-3 py-2 text-center">Rata-Rata</th>
                            <th class="px-3 py-2">Status Naik/Lulus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($data['rankedRows'] as $row)
                            <tr>
                                <td class="px-3 py-2.5 text-center">
                                    @if($row['peringkat'])
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full text-xs font-bold {{ $row['peringkat'] <= 3 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $row['peringkat'] }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-xs font-mono text-slate-500">{{ $row['siswa']?->nisn ?: '-' }} / {{ $row['siswa']?->nipd ?: '-' }}</td>
                                <td class="px-3 py-2.5 font-medium text-slate-800">{{ $row['siswa']?->nama ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-center">{{ $row['siswa']?->jenis_kelamin ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-center text-xs">{{ $row['mapel_dinilai'] }} / {{ $data['pembelajarans']->count() }}</td>
                                <td class="px-3 py-2.5 text-center font-bold">{{ $row['total_nilai'] }}</td>
                                <td class="px-3 py-2.5 text-center font-semibold text-sky-700">{{ $row['rata_rata'] }}</td>
                                <td class="px-3 py-2.5 text-xs">{{ $row['catatan_walas']?->status_naik_kelas ?? 'Belum Ditentukan' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-6 text-center text-slate-400">Belum ada siswa di kelas ini.</td>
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
