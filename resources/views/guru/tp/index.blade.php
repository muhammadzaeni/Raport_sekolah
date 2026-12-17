@extends('layouts.app')

@section('title', 'Input Tujuan Pembelajaran (TP) - Raport SMAS MANBAUL HUDA')
@section('header', 'Input Tujuan Pembelajaran (TP)')

@section('content')
<div class="space-y-5">
    <!-- Filter Tingkat (X, XI, XII), Mata Pelajaran & Kelas -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div>
            <h2 class="font-semibold text-slate-800">Pilih Tingkat, Mata Pelajaran &amp; Kelas</h2>
            <p class="text-xs text-slate-500">Pilih tingkat kelas (X, XI, XII) dan mata pelajaran yang Anda ampu untuk mengelola atau mengimpor Tujuan Pembelajaran.</p>
        </div>

        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tingkat Kelas</label>
                <select name="tingkat" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Tingkat (X, XI, XII)</option>
                    <option value="10" @selected($tingkat === '10')>Kelas X (Tingkat 10)</option>
                    <option value="11" @selected($tingkat === '11')>Kelas XI (Tingkat 11)</option>
                    <option value="12" @selected($tingkat === '12')>Kelas XII (Tingkat 12)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Mata Pelajaran</label>
                <select name="mata_pelajaran_id" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Mata Pelajaran</option>
                    @foreach($availableMapels as $m)
                        <option value="{{ $m->id }}" @selected($mapelId === $m->id)>{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kelas / Rombel (Target)</label>
                <select name="pembelajaran_id" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Kelas Sesuai Filter ({{ $filteredPembelajarans->count() }} Kelas)</option>
                    @foreach($filteredPembelajarans as $fp)
                        <option value="{{ $fp->id }}" @selected($pembelajaranId === $fp->id)>
                            {{ $fp->rombel->nama }} &mdash; {{ $fp->mataPelajaran->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <a href="{{ route('guru.tp.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 border border-slate-300 bg-white rounded-lg text-xs font-medium text-slate-700 hover:bg-slate-50">
                    <x-icon name="refresh" class="w-3.5 h-3.5" />
                    <span>Reset Filter</span>
                </a>
            </div>
        </form>
    </div>

    <!-- Tambah Manual + Download/Import Template Excel TP -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-semibold text-slate-800">Tambah TP Manual</h2>
            <p class="text-xs text-slate-500">Akan ditambahkan ke <strong>{{ $targetPembelajarans->count() }} kelas/mapel</strong> sesuai pilihan filter di atas.</p>
            <form action="{{ route('guru.tp.store') }}" method="POST" class="space-y-3">
                @csrf
                <input type="hidden" name="tingkat" value="{{ $tingkat }}">
                <input type="hidden" name="mata_pelajaran_id" value="{{ $mapelId }}">
                <input type="hidden" name="pembelajaran_id" value="{{ $pembelajaranId }}">

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Kode TP</label>
                        <input type="text" name="kode_tp" placeholder="TP.1"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs text-slate-600 mb-1">Deskripsi Tujuan Pembelajaran</label>
                        <input type="text" name="deskripsi" required placeholder="Contoh: Peserta didik mampu memahami..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-medium">
                    <x-icon name="plus" />
                    <span>Simpan TP</span>
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-slate-800">Import Excel Tujuan Pembelajaran (TP)</h2>
                    <p class="text-xs text-slate-500">Unduh template Excel (.xlsx), isi kode &amp; deskripsi TP, lalu unggah kembali.</p>
                </div>
                <a href="{{ route('guru.tp.template', ['tingkat' => $tingkat, 'mata_pelajaran_id' => $mapelId, 'pembelajaran_id' => $pembelajaranId]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Download Template TP</span>
                </a>
            </div>

            <form action="{{ route('guru.tp.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 pt-2">
                @csrf
                <input type="hidden" name="tingkat" value="{{ $tingkat }}">
                <input type="hidden" name="mata_pelajaran_id" value="{{ $mapelId }}">
                <input type="hidden" name="pembelajaran_id" value="{{ $pembelajaranId }}">

                <input type="file" name="file" accept=".xlsx,.csv" required
                       class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white file:mr-2 file:py-1 file:px-2.5 file:rounded file:border-0 file:bg-sky-50 file:text-sky-700 file:font-semibold">
                <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold">
                    <x-icon name="upload" class="w-3.5 h-3.5" />
                    <span>Import Template TP</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Daftar TP per Kelas & Mapel -->
    <div class="space-y-4">
        @forelse($targetPembelajarans as $pemb)
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 text-xs font-semibold">Kelas {{ $pemb->rombel->nama }} (Tingkat {{ $pemb->rombel->tingkat_pendidikan_id }})</span>
                        <h3 class="font-semibold text-slate-800 mt-1">{{ $pemb->mataPelajaran->nama }}</h3>
                    </div>
                    <a href="{{ route('guru.penilaian.show', $pemb) }}" class="text-xs text-sky-600 hover:underline font-medium">
                        Buka Input Nilai Raport &rarr;
                    </a>
                </div>

                <div class="space-y-1.5">
                    @forelse($pemb->tujuanPembelajarans as $tp)
                        <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 text-xs">
                            <div>
                                <span class="font-bold text-sky-700 mr-2">{{ $tp->kode_tp }}</span>
                                <span class="text-slate-700">{{ $tp->deskripsi }}</span>
                            </div>
                            <form action="{{ route('guru.penilaian.tp.destroy', $tp) }}" method="POST"
                                  onsubmit="return confirm('Hapus TP {{ addslashes($tp->kode_tp) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded ml-3 font-medium">
                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400">Belum ada Tujuan Pembelajaran pada kelas &amp; mapel ini.</div>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
                Tidak ada data pembelajaran untuk pilihan filter saat ini.
            </div>
        @endforelse
    </div>
</div>
@endsection
