@extends('layouts.app')

@section('title', 'Status Penilaian - Raport SMAS MANBAUL HUDA')
@section('header', 'Status Penilaian & Progres Pengerjaan')

@section('content')
<div class="space-y-6">
    <!-- Info Tanggal Pembagian Rapor -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-slate-600">
            Acuan Deadline (Warning H-5):
            @if($setting->tanggal_rapor)
                <strong class="text-slate-800">{{ $setting->tanggal_rapor->format('d/m/Y') }}</strong>
                @if(isset($h5Warning['days_remaining']))
                    <span class="ml-1 px-2 py-0.5 rounded-full font-semibold {{ $h5Warning['days_remaining'] <= 5 ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-700' }}">
                        {{ $h5Warning['days_remaining'] > 0 ? "H-{$h5Warning['days_remaining']}" : ($h5Warning['days_remaining'] === 0 ? 'Hari-H' : 'Lewat H+'.abs($h5Warning['days_remaining'])) }}
                    </span>
                @endif
            @else
                <span class="text-amber-700 font-medium">Tanggal rapor belum diatur oleh Admin</span>
            @endif
        </div>
        @if($isAdminOrKepsek && auth()->user()->hasRole('admin'))
            <a href="{{ route('admin.deadline.index') }}" class="text-xs text-sky-600 hover:underline font-medium">
                Atur Alert Batasan Waktu &rarr;
            </a>
        @endif
    </div>

    <!-- Progres Pengerjaan Pribadi (Guru Mapel & Walas) -->
    @if(! $isAdminOrKepsek)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @if($isGuru && $myGuruSummary)
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Progres Guru Mata Pelajaran</div>
                            <div class="text-lg font-bold text-slate-800 mt-0.5">{{ $myGuruSummary['persen'] }}% Selesai</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $myGuruSummary['mapel_belum'] === 0 && $myGuruSummary['total_mapel'] > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $myGuruSummary['mapel_lengkap'] }} / {{ $myGuruSummary['total_mapel'] }} Mapel Lengkap
                        </span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-sky-600 h-2.5 rounded-full" style="width: {{ $myGuruSummary['persen'] }}%"></div>
                    </div>
                    <div class="text-xs text-slate-500">
                        Total nilai terisi: <strong>{{ $myGuruSummary['terisi_nilai'] }}</strong> dari <strong>{{ $myGuruSummary['target_nilai'] }}</strong> siswa di seluruh mapel yang Anda ampu.
                    </div>
                </div>
            @endif

            @if($isWalas)
                @php($walasTotalSiswa = $walasProgress->sum('total_siswa'))
                @php($walasTerisi = $walasProgress->sum('catatan_terisi'))
                @php($walasPersen = $walasTotalSiswa > 0 ? (int) round(($walasTerisi / $walasTotalSiswa) * 100) : 0)
                <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Progres Wali Kelas</div>
                            <div class="text-lg font-bold text-slate-800 mt-0.5">{{ $walasPersen }}% Selesai</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $walasTotalSiswa > 0 && $walasTerisi >= $walasTotalSiswa ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ $walasTerisi }} / {{ $walasTotalSiswa }} Siswa
                        </span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                        <div class="bg-emerald-600 h-2.5 rounded-full" style="width: {{ $walasPersen }}%"></div>
                    </div>
                    <div class="text-xs text-slate-500">
                        Kelengkapan absensi &amp; catatan wali kelas pada {{ $walasProgress->count() }} rombel perwalian Anda.
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Status Penilaian Mapel & Kelas (Admin melihat semua; Guru Mapel hanya mapel yang dia isi) -->
    @if($isAdminOrKepsek || $isGuru)
        @php($tableRows = $isAdminOrKepsek ? $allPembelajarans : $guruPembelajarans)
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-slate-800">
                        {{ $isAdminOrKepsek ? 'Status Penilaian Semua Mapel & Kelas' : 'Status Penilaian Mapel yang Anda Ampu' }}
                    </h2>
                    <p class="text-xs text-slate-500">Membandingkan jumlah nilai terisi dengan jumlah siswa pada masing-masing kelas.</p>
                </div>

                <form method="GET" class="flex flex-wrap gap-2 text-xs">
                    <select name="tingkat" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                        <option value="">Semua Tingkat</option>
                        <option value="10" @selected($tingkat === '10')>Kelas X</option>
                        <option value="11" @selected($tingkat === '11')>Kelas XI</option>
                        <option value="12" @selected($tingkat === '12')>Kelas XII</option>
                    </select>
                    <select name="rombel_id" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                        <option value="">Semua Kelas</option>
                        @foreach($rombels as $r)
                            <option value="{{ $r->id }}" @selected($rombelId === $r->id)>{{ $r->nama }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white">
                        <option value="">Semua Status</option>
                        <option value="belum" @selected($statusFilter === 'belum')>Belum Lengkap</option>
                        <option value="lengkap" @selected($statusFilter === 'lengkap')>Lengkap</option>
                    </select>
                    <button type="submit" class="hidden" aria-hidden="true">Filter</button>
                    @if($tingkat !== '' || $rombelId > 0 || $statusFilter !== '')
                        <a href="{{ route('status-penilaian.index') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg font-medium">
                            <x-icon name="refresh" class="w-3.5 h-3.5" />
                            <span>Reset</span>
                        </a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2">No</th>
                            <th class="px-3 py-2">Kelas / Rombel</th>
                            <th class="px-3 py-2">Mata Pelajaran</th>
                            <th class="px-3 py-2">Guru Pengampu</th>
                            <th class="px-3 py-2 text-center">Nilai Terisi / Siswa</th>
                            <th class="px-3 py-2 w-40">Progres</th>
                            <th class="px-3 py-2 text-center">Status</th>
                            <th class="px-3 py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tableRows as $pemb)
                            <tr>
                                <td class="px-3 py-2.5 text-xs text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-2.5 font-semibold">{{ $pemb->rombel->nama }}</td>
                                <td class="px-3 py-2.5">{{ $pemb->mataPelajaran->nama }}</td>
                                <td class="px-3 py-2.5 text-xs">{{ $pemb->gtk?->nama ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-center font-mono text-xs">
                                    <strong>{{ $pemb->dinilai_count }}</strong> / {{ $pemb->total_siswa }} siswa
                                </td>
                                <td class="px-3 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden">
                                            <div class="h-2 rounded-full {{ $pemb->is_complete ? 'bg-emerald-500' : ($pemb->dinilai_count > 0 ? 'bg-amber-500' : 'bg-rose-500') }}"
                                                 style="width: {{ $pemb->progres_persen }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-slate-600 w-9 text-right">{{ $pemb->progres_persen }}%</span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if($pemb->status_label === 'Lengkap')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Lengkap</span>
                                    @elseif($pemb->status_label === 'Sebagian')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">Sebagian</span>
                                    @elseif($pemb->status_label === 'Belum Ada Siswa')
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">0 Siswa</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Belum Diisi</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <a href="{{ route('guru.penilaian.show', $pemb) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 bg-sky-600 hover:bg-sky-700 text-white rounded text-xs font-medium">
                                        <x-icon name="edit" class="w-3.5 h-3.5" />
                                        <span>{{ $pemb->is_complete ? 'Lihat Nilai' : 'Isi Nilai' }}</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-6 text-center text-slate-400">Tidak ada data pembelajaran yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Khusus Wali Kelas (termasuk Guru Mapel + Walas): Status Mapel di Kelas Perwalian -->
    @if(($isWalas && ! $isAdminOrKepsek) || $isAdminOrKepsek)
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <div>
                <h2 class="font-semibold text-slate-800">
                    {{ $isAdminOrKepsek ? 'Progres Pengerjaan Wali Kelas' : 'Status Penilaian Kelas Perwalian Anda (Wali Kelas)' }}
                </h2>
                <p class="text-xs text-slate-500">Memantau kelengkapan input absensi/catatan wali kelas serta progres seluruh mapel di kelas perwalian.</p>
            </div>

            <div class="space-y-4">
                @forelse($walasProgress as $wp)
                    <div class="border border-slate-200 rounded-xl p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="font-bold text-slate-800">Kelas {{ $wp['rombel']->display_nama }} ({{ $wp['total_siswa'] }} Siswa)</div>
                                <div class="text-xs text-slate-500">Wali Kelas: {{ $wp['rombel']->waliKelas?->nama ?? '-' }}</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-semibold">
                                    Catatan Walas: {{ $wp['catatan_terisi'] }}/{{ $wp['total_siswa'] }} ({{ $wp['persen_walas'] }}%)
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 font-semibold">
                                    Mapel Lengkap: {{ $wp['mapel_summary']['mapel_lengkap'] }}/{{ $wp['mapel_summary']['total_mapel'] }} ({{ $wp['mapel_summary']['persen'] }}%)
                                </span>
                                @if($isAdminOrKepsek)
                                    <a href="{{ route('laporan.raport.index', ['rombel_id' => $wp['rombel']->id]) }}" class="px-3 py-1 bg-slate-800 text-white rounded-lg font-medium">
                                        Cetak Rapor Kelas
                                    </a>
                                @else
                                    <a href="{{ route('walas.rapor.index') }}" class="px-3 py-1 bg-slate-800 text-white rounded-lg font-medium">
                                        Kelola Rapor Kelas
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if($isWalas && ! $isAdminOrKepsek && $wp['mapels']->isNotEmpty())
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 pt-1">
                                @foreach($wp['mapels'] as $m)
                                    <div class="rounded-lg border border-slate-200 px-3 py-2 text-xs flex items-center justify-between gap-2 bg-slate-50">
                                        <div class="min-w-0">
                                            <div class="font-medium text-slate-800 truncate">{{ $m->mataPelajaran->nama }}</div>
                                            <div class="text-[11px] text-slate-500 truncate">{{ $m->gtk?->nama ?? '-' }}</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full font-semibold shrink-0 {{ $m->is_complete ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                            {{ $m->dinilai_count }}/{{ $m->total_siswa }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-xs text-slate-400">Belum ada kelas perwalian.</div>
                @endforelse
            </div>
        </div>
    @endif

    <!-- Progres Pengerjaan per Akun Guru Mapel (Khusus Admin / Kepsek) -->
    @if($isAdminOrKepsek)
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-semibold text-slate-800">Progres Pengerjaan per Akun Guru Mata Pelajaran</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Nama Guru</th>
                            <th class="px-3 py-2">Username</th>
                            <th class="px-3 py-2 text-center">Mapel Lengkap</th>
                            <th class="px-3 py-2 text-center">Nilai Terisi</th>
                            <th class="px-3 py-2 w-48">Progres</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($guruProgressAll as $gp)
                            @php($s = $gp['summary'])
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $gp['gtk']->nama }}</td>
                                <td class="px-3 py-2 font-mono text-xs text-slate-500">{{ $gp['username'] ?? '-' }}</td>
                                <td class="px-3 py-2 text-center text-xs">{{ $s['mapel_lengkap'] }} / {{ $s['total_mapel'] }}</td>
                                <td class="px-3 py-2 text-center text-xs">{{ $s['terisi_nilai'] }} / {{ $s['target_nilai'] }}</td>
                                <td class="px-3 py-2">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 bg-slate-200 rounded-full h-2 overflow-hidden">
                                            <div class="h-2 rounded-full {{ $s['persen'] >= 100 ? 'bg-emerald-500' : 'bg-sky-500' }}"
                                                 style="width: {{ $s['persen'] }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold w-9 text-right">{{ $s['persen'] }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-4 text-center text-slate-400 text-xs">Belum ada data guru pengampu.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
