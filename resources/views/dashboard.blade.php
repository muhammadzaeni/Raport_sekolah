@extends('layouts.app')

@section('title', 'Dashboard - Raport SMAS MANBAUL HUDA')
@section('header', 'Dashboard Akademik')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Guru & Tenaga Kependidikan</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['gtk'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Peserta Didik</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['siswa'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Rombongan Belajar (Reguler)</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['rombel'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Pembelajaran Aktif</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['pembelajaran'] }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Progres Penilaian</div>
        <div class="text-2xl font-bold text-sky-600 mt-1">{{ $stats['progres_nilai'] }}%</div>
    </div>
</div>

@if($myPembelajarans->isNotEmpty())
<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-semibold text-slate-800">Mata Pelajaran yang Anda Ampu</h2>
            @if($myGuruSummary)
                <p class="text-xs text-slate-500">
                    Progres Pengisian Nilai Anda: <strong>{{ $myGuruSummary['persen'] }}%</strong>
                    ({{ $myGuruSummary['terisi_nilai'] }}/{{ $myGuruSummary['target_nilai'] }} siswa &bull; {{ $myGuruSummary['mapel_lengkap'] }}/{{ $myGuruSummary['total_mapel'] }} mapel lengkap)
                </p>
            @endif
        </div>
        <a href="{{ route('status-penilaian.index') }}" class="text-xs text-sky-600 hover:underline font-medium">Lihat Status Penilaian &rarr;</a>
    </div>
    @if($myGuruSummary)
        <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
            <div class="bg-sky-600 h-2 rounded-full" style="width: {{ $myGuruSummary['persen'] }}%"></div>
        </div>
    @endif
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @foreach($myPembelajarans as $pemb)
            <a href="{{ route('guru.penilaian.show', $pemb) }}"
               class="border border-slate-200 rounded-lg p-3.5 hover:border-sky-400 hover:bg-sky-50/40 transition space-y-1.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-sky-600 font-semibold">Kelas {{ $pemb->rombel->display_nama }} (Fase {{ $pemb->rombel->fase }})</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $pemb->is_complete ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                        {{ $pemb->dinilai_count }}/{{ $pemb->total_siswa }} ({{ $pemb->progres_persen }}%)
                    </span>
                </div>
                <div class="font-medium text-slate-800">{{ $pemb->mataPelajaran->nama }}</div>
                <div class="text-xs text-slate-500">Klik untuk input TP &amp; Nilai &rarr;</div>
            </a>
        @endforeach
    </div>
</div>
@endif

@if($myWalasProgress->isNotEmpty())
<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold text-slate-800">Kelas Perwalian Anda (Wali Kelas)</h2>
        <a href="{{ route('status-penilaian.index') }}" class="text-xs text-emerald-600 hover:underline font-medium">Cek Status Kelas Perwalian &rarr;</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        @foreach($myWalasProgress as $wp)
            <a href="{{ route('walas.rapor.index') }}"
               class="border border-slate-200 rounded-lg p-3.5 hover:border-emerald-400 hover:bg-emerald-50/40 transition space-y-2">
                <div class="flex items-center justify-between">
                    <div class="font-semibold text-slate-800">{{ $wp['rombel']->nama }}</div>
                    <span class="text-xs font-semibold text-emerald-700">{{ $wp['persen_walas'] }}% Catatan</span>
                </div>
                <div class="text-xs text-slate-500">{{ $wp['total_siswa'] }} Siswa &bull; Mapel lengkap: {{ $wp['mapel_summary']['mapel_lengkap'] }}/{{ $wp['mapel_summary']['total_mapel'] }}</div>
                <div class="w-full bg-slate-200 rounded-full h-1.5 overflow-hidden">
                    <div class="bg-emerald-500 h-1.5 rounded-full" style="width: {{ $wp['persen_walas'] }}%"></div>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endif

@if($mySiswaRombel)
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="font-semibold text-slate-800">Rapor Digital Anda</h2>
            <p class="text-xs text-slate-500">Kelas {{ $mySiswaRombel->rombel->nama }} &bull; Fase {{ $mySiswaRombel->rombel->fase }}</p>
        </div>
        <a href="{{ route('walas.rapor.cetak', $mySiswaRombel) }}" target="_blank"
           class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-sm rounded-lg font-medium">
            <x-icon name="print" />
            <span>Lihat / Cetak Rapor</span>
        </a>
    </div>
</div>
@endif

@if(auth()->user()->hasRole('admin'))
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="flex items-center justify-between mb-3">
        <h2 class="font-semibold text-slate-800">Riwayat Sinkronisasi Dapodik Terakhir</h2>
        <a href="{{ route('admin.dapodik.index') }}" class="text-xs text-sky-600 hover:underline">Kelola Koneksi Dapodik &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-3 py-2">Waktu</th>
                    <th class="px-3 py-2">Endpoint</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2">Jumlah Data</th>
                    <th class="px-3 py-2">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($syncLogs as $log)
                    <tr>
                        <td class="px-3 py-2 text-xs text-slate-500">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $log->endpoint }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $log->status === 'success' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td class="px-3 py-2">{{ $log->records_processed }}</td>
                        <td class="px-3 py-2 text-xs text-slate-600">{{ $log->message }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-4 text-center text-slate-400 text-xs">Belum ada riwayat sinkronisasi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
