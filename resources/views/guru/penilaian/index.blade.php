@extends('layouts.app')

@section('title', 'Input Nilai Raport - Raport SMAS MANBAUL HUDA')
@section('header', 'Input Nilai Raport')

@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs text-slate-500">Progres Pengisian Nilai Anda</div>
            <div class="font-bold text-slate-800 text-base">
                {{ $guruSummary['persen'] }}%
                <span class="text-xs font-normal text-slate-500">
                    ({{ $guruSummary['terisi_nilai'] }}/{{ $guruSummary['target_nilai'] }} siswa &bull; {{ $guruSummary['mapel_lengkap'] }}/{{ $guruSummary['total_mapel'] }} mapel lengkap)
                </span>
            </div>
        </div>
        <div class="w-full sm:w-64 bg-slate-200 rounded-full h-2.5 overflow-hidden">
            <div class="bg-sky-600 h-2.5 rounded-full" style="width: {{ $guruSummary['persen'] }}%"></div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-slate-800">Daftar Kelas &amp; Mata Pelajaran</h2>
            <form method="GET" class="flex flex-wrap gap-2 text-xs">
                <select name="tingkat" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                    <option value="">Semua Tingkat</option>
                    <option value="10" @selected($tingkat === '10')>Kelas X</option>
                    <option value="11" @selected($tingkat === '11')>Kelas XI</option>
                    <option value="12" @selected($tingkat === '12')>Kelas XII</option>
                </select>
                <select name="mata_pelajaran_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 bg-white">
                    <option value="">Semua Mapel</option>
                    @foreach($availableMapels as $m)
                        <option value="{{ $m->id }}" @selected($mapelId === $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Rombel / Fase</th>
                        <th class="px-3 py-2">Mata Pelajaran</th>
                        <th class="px-3 py-2">Guru Pengampu</th>
                        <th class="px-3 py-2">Jumlah TP</th>
                        <th class="px-3 py-2">Siswa Dinilai</th>
                        <th class="px-3 py-2">Progres</th>
                        <th class="px-3 py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pembelajarans as $pemb)
                        <tr>
                            <td class="px-3 py-2.5 font-semibold">{{ $pemb->rombel->nama }} (Fase {{ $pemb->rombel->fase }})</td>
                            <td class="px-3 py-2.5">{{ $pemb->mataPelajaran->nama }}</td>
                            <td class="px-3 py-2.5 text-xs">{{ $pemb->gtk?->nama ?? '-' }}</td>
                            <td class="px-3 py-2.5">{{ $pemb->tujuan_pembelajarans_count }} TP</td>
                            <td class="px-3 py-2.5 font-mono text-xs">{{ $pemb->dinilai_count }} / {{ $pemb->total_siswa }}</td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $pemb->is_complete ? 'bg-emerald-100 text-emerald-700' : ($pemb->dinilai_count > 0 ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700') }}">
                                    {{ $pemb->progres_persen }}% ({{ $pemb->status_label }})
                                </span>
                            </td>
                            <td class="px-3 py-2.5">
                                <a href="{{ route('guru.penilaian.show', $pemb) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-medium">
                                    <x-icon name="edit" class="w-3.5 h-3.5" />
                                    <span>Input Nilai Raport</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-6 text-center text-slate-400">Belum ada jadwal pembelajaran untuk akun Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
