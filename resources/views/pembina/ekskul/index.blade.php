@extends('layouts.app')

@section('title', 'Input Nilai Ekstrakurikuler - Raport SMAS MANBAUL HUDA')
@section('header', 'Input Nilai Ekstrakurikuler (Pembina Ekskul)')

@section('content')
<div class="space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-semibold text-slate-800">Pilih Ekstrakurikuler &amp; Daftar Siswa</h2>
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Kegiatan Ekstrakurikuler</label>
                    <select name="ekstrakurikuler_id" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        @forelse($ekskuls as $e)
                            <option value="{{ $e->id }}" @selected($selectedEkskul?->id === $e->id)>{{ $e->nama }}</option>
                        @empty
                            <option value="">Belum ada ekstrakurikuler</option>
                        @endforelse
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Sumber Daftar Siswa</label>
                    <select name="rombel_id" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        @if($ekskulRombel)
                            <option value="ekskul" @selected($requestedRombel === 'ekskul')>
                                Peserta Ekskul Terdaftar Dapodik ({{ $ekskulRombel->anggotaRombels()->count() }} Siswa)
                            </option>
                        @endif
                        @foreach($rombels as $r)
                            <option value="{{ $r->id }}" @selected((string) $r->id === $requestedRombel)>Kelas {{ $r->display_nama }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-semibold text-slate-800">Tambah Ekstrakurikuler Baru</h2>
            <form action="{{ route('pembina.ekskul.store') }}" method="POST" class="flex gap-2">
                @csrf
                <input type="text" name="nama" required placeholder="Contoh: Paskibra / PMR / Futsal"
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="inline-flex items-center gap-1 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-semibold">
                    <x-icon name="plus" class="w-3.5 h-3.5" />
                    <span>Tambah</span>
                </button>
            </form>
        </div>
    </div>

    @if($selectedEkskul)
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <div>
                <h2 class="font-semibold text-slate-800">Penilaian {{ $selectedEkskul->nama }} ({{ $studentRows->count() }} Siswa)</h2>
                <p class="text-xs text-slate-500">Nilai yang diisi di sini otomatis tersimpan ke raport kelas reguler masing-masing siswa.</p>
            </div>

            <form action="{{ route('pembina.ekskul.save') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="ekstrakurikuler_id" value="{{ $selectedEkskul->id }}">

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                            <tr>
                                <th class="px-3 py-2 w-10">No</th>
                                <th class="px-3 py-2">Nama Siswa</th>
                                <th class="px-3 py-2">Kelas</th>
                                <th class="px-3 py-2 w-48">Predikat</th>
                                <th class="px-3 py-2">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($studentRows as $row)
                                @php($ne = $nilaiMap->get($row['target_anggota_id']))
                                <tr>
                                    <td class="px-3 py-2.5 text-xs text-slate-500">{{ $loop->iteration }}</td>
                                    <td class="px-3 py-2.5">
                                        <div class="font-medium text-slate-800">{{ $row['siswa']?->nama ?? '-' }}</div>
                                        <div class="text-xs text-slate-400 font-mono">{{ $row['siswa']?->nisn ?: '-' }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs">{{ $row['kelas_nama'] }}</td>
                                    <td class="px-3 py-2.5">
                                        <select name="nilai[{{ $row['target_anggota_id'] }}][predikat]" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            <option value="">-- Tidak Ikut --</option>
                                            @foreach(['Sangat Baik', 'Baik', 'Cukup', 'Kurang'] as $pred)
                                                <option value="{{ $pred }}" @selected($ne?->predikat === $pred)>{{ $pred }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input type="text" name="nilai[{{ $row['target_anggota_id'] }}][keterangan]" value="{{ $ne?->keterangan }}"
                                               placeholder="Catatan kegiatan ekskul (opsional)..."
                                               class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada siswa pada sumber daftar yang dipilih.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($studentRows->isNotEmpty())
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                            <x-icon name="save" />
                            <span>Simpan Nilai Ekskul</span>
                        </button>
                    </div>
                @endif
            </form>
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
            Tambahkan ekstrakurikuler dan pastikan data rombel tersedia terlebih dahulu.
        </div>
    @endif
</div>
@endsection
