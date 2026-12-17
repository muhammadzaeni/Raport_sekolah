@extends('layouts.app')

@section('title', 'Data Rombel - Raport SMAS MANBAUL HUDA')
@section('header', 'Rombongan Belajar & Wali Kelas')

@section('content')
<div class="space-y-5">
    <!-- Pilihan Filter Sebelum Menampilkan Rombel -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-slate-800">Pilih Tampilan Data Rombel &amp; Wali Kelas</h2>
                <p class="text-xs text-slate-500">Pilih berdasarkan tingkat kelas, jenis rombel, atau tampilkan semua data rombel.</p>
            </div>
            <button type="button" onclick="openManualSiswaModal()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
                <x-icon name="plus" />
                <span>Input Manual Siswa Baru</span>
            </button>
        </div>

        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <input type="hidden" name="tampil" value="1">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tingkat Kelas</label>
                <select name="tingkat" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Tingkat (X, XI, XII)</option>
                    <option value="10" @selected($tingkat === '10')>Kelas X (Tingkat 10)</option>
                    <option value="11" @selected($tingkat === '11')>Kelas XI (Tingkat 11)</option>
                    <option value="12" @selected($tingkat === '12')>Kelas XII (Tingkat 12)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Rombel</label>
                <select name="jenis" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Jenis</option>
                    <option value="reguler" @selected($jenis === 'reguler')>Reguler</option>
                    <option value="matpel_pilihan" @selected($jenis === 'matpel_pilihan')>Mapel Pilihan</option>
                    <option value="ekskul" @selected($jenis === 'ekskul')>Ekskul</option>
                </select>
            </div>

            <div class="md:col-span-2 flex flex-wrap gap-2">
                <button type="submit" class="hidden" aria-hidden="true">Filter</button>
                <a href="{{ route('admin.akademik.rombel', ['tampil' => 1]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-lg text-xs font-semibold">
                    <x-icon name="building" class="w-3.5 h-3.5" />
                    <span>Tampilkan Semua</span>
                </a>
                @if($hasFilter)
                    <a href="{{ route('admin.akademik.rombel') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-medium">
                        <x-icon name="refresh" class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        @if(! $hasFilter)
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center space-y-2">
                <div class="text-sm font-semibold text-slate-700">Data rombel belum ditampilkan</div>
                <p class="text-xs text-slate-500">
                    Silakan pilih <strong>Tingkat Kelas</strong>, <strong>Jenis Rombel</strong>, atau klik tombol <strong>Tampilkan Semua</strong> di atas untuk melihat daftar rombel dan wali kelas.
                </p>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-semibold text-slate-800">Daftar Rombel &amp; Wali Kelas ({{ $rombels->count() }} Rombel)</h2>
                    <p class="text-xs text-slate-500">Klik tombol ikon mata pada kolom <strong>Jml Siswa</strong> untuk melihat daftar siswa, memindahkan ke kelas lain, atau menghapus siswa.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Nama Rombel</th>
                            <th class="px-3 py-2">Jenis</th>
                            <th class="px-3 py-2">Tingkat / Fase</th>
                            <th class="px-3 py-2">Kurikulum</th>
                            <th class="px-3 py-2">Wali Kelas / Pembina</th>
                            <th class="px-3 py-2">Jml Siswa</th>
                            <th class="px-3 py-2">Jml Mapel</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rombels as $rombel)
                            <tr>
                                <td class="px-3 py-2.5 font-semibold">{{ $rombel->nama }}</td>
                                <td class="px-3 py-2.5 text-xs">
                                    @if($rombel->jenis_rombel === 'matpel_pilihan')
                                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-semibold">Mapel Pilihan</span>
                                    @elseif($rombel->jenis_rombel === 'ekskul')
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">Ekskul</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Reguler</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5">Kelas {{ $rombel->tingkat_pendidikan_id }} (Fase {{ $rombel->fase }})</td>
                                <td class="px-3 py-2.5 text-xs">{{ $rombel->kurikulum }}</td>
                                <td class="px-3 py-2.5">{{ $rombel->waliKelas?->nama ?? '-' }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="inline-flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 font-semibold text-xs">
                                            {{ $rombel->anggota_rombels_count }} Siswa
                                        </span>
                                        <button type="button"
                                                onclick="openRombelModal({{ $rombel->id }})"
                                                title="Lihat &amp; Edit Daftar Siswa {{ $rombel->nama }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-sky-50 hover:border-sky-400 text-slate-700 hover:text-sky-700 text-xs font-medium transition">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Lihat Siswa</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">{{ $rombel->pembelajarans_count }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-6 text-center text-slate-400">Tidak ada data rombel yang sesuai dengan filter yang dipilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Modal Kelola Siswa per Rombel -->
@foreach($rombels as $rombel)
    @php($sortedAnggota = $rombel->anggotaRombels->sortBy(fn ($a) => $a->siswa?->nama ?? ''))
    <div id="rombel-modal-{{ $rombel->id }}"
         class="rombel-modal fixed inset-0 z-50 hidden bg-slate-900/60 items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div>
                    <h3 class="font-bold text-slate-800 text-base">
                        Daftar Siswa Kelas {{ $rombel->nama }}
                        <span class="ml-1 px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 text-xs">{{ $rombel->anggota_rombels_count }} Siswa</span>
                    </h3>
                    <p class="text-xs text-slate-500">Wali Kelas: {{ $rombel->waliKelas?->nama ?? '-' }} &bull; Pindahkan siswa ke rombel lain atau hapus dari kelas ini.</p>
                </div>
                <button type="button" onclick="closeRombelModal({{ $rombel->id }})"
                        class="w-8 h-8 rounded-lg hover:bg-slate-200 text-slate-500 text-lg font-bold">&times;</button>
            </div>

            <!-- Tambah Siswa ke Rombel -->
            <div class="px-5 py-3 border-b border-slate-200 bg-sky-50/50">
                <form action="{{ route('admin.akademik.rombel.anggota.add', $rombel) }}" method="POST" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <span class="text-xs font-medium text-slate-700">Tambah Siswa ke {{ $rombel->nama }}:</span>
                    <select name="siswa_id" required class="flex-1 min-w-[220px] rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        <option value="">-- Pilih Siswa --</option>
                        @foreach($siswas as $s)
                            <option value="{{ $s->id }}">{{ $s->nama }} ({{ $s->nisn ?: ($s->nipd ?: '-') }})</option>
                        @endforeach
                    </select>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-xs font-semibold">
                        <x-icon name="plus" class="w-3.5 h-3.5" />
                        <span>Tambah ke Kelas</span>
                    </button>
                </form>
            </div>

            <!-- Tabel Anggota Rombel -->
            <div class="flex-1 overflow-y-auto p-5">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2 w-10">No</th>
                            <th class="px-3 py-2">Nama Siswa</th>
                            <th class="px-3 py-2">NISN / NIPD</th>
                            <th class="px-3 py-2 w-10 text-center">L/P</th>
                            <th class="px-3 py-2">Pindah ke Kelas</th>
                            <th class="px-3 py-2 text-right">Hapus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($sortedAnggota as $anggota)
                            <tr>
                                <td class="px-3 py-2.5 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-2.5 font-medium text-slate-800">{{ $anggota->siswa?->nama ?? '-' }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-500">{{ $anggota->siswa?->nisn ?: '-' }} / {{ $anggota->siswa?->nipd ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-center">{{ $anggota->siswa?->jenis_kelamin ?? '-' }}</td>
                                <td class="px-3 py-2.5">
                                    <form action="{{ route('admin.akademik.rombel.anggota.move', $anggota) }}" method="POST" class="flex items-center gap-1.5">
                                        @csrf
                                        <select name="target_rombel_id" required class="rounded border border-slate-300 px-2 py-1 text-xs bg-white">
                                            @foreach($allRombels as $target)
                                                @if($target->id !== $rombel->id)
                                                    <option value="{{ $target->id }}">{{ $target->nama }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded text-xs font-medium">
                                            <x-icon name="swap" class="w-3.5 h-3.5" />
                                            <span>Pindah</span>
                                        </button>
                                    </form>
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    <form action="{{ route('admin.akademik.rombel.anggota.remove', $anggota) }}" method="POST"
                                          onsubmit="return confirm('Hapus {{ addslashes($anggota->siswa?->nama ?? 'siswa ini') }} dari kelas {{ addslashes($rombel->nama) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded text-xs font-medium">
                                            <x-icon name="trash" class="w-3.5 h-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-6 text-center text-slate-400">Belum ada siswa di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endforeach

<!-- Modal Input Manual Siswa Baru (untuk siswa yang belum masuk Dapodik) -->
<div id="manual-siswa-modal"
     onclick="if (event.target === this) closeManualSiswaModal()"
     class="fixed inset-0 z-50 hidden bg-slate-900/60 items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div>
                <h3 class="font-bold text-slate-800 text-base">Input Manual Siswa Baru</h3>
                <p class="text-xs text-slate-500">Khusus siswa yang belum masuk Dapodik agar tetap bisa dinilai dan dicetak raport-nya.</p>
            </div>
            <button type="button" onclick="closeManualSiswaModal()"
                    class="w-8 h-8 rounded-lg hover:bg-slate-200 text-slate-500 text-lg font-bold">&times;</button>
        </div>

        <form action="{{ route('admin.akademik.siswa.store-manual') }}" method="POST" class="p-5 space-y-4 overflow-y-auto">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lengkap Siswa <span class="text-rose-600">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Masukkan nama lengkap siswa..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Jenis Kelamin <span class="text-rose-600">*</span></label>
                    <select name="jenis_kelamin" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki (L)</option>
                        <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan (P)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Pilihan Kelas / Rombel <span class="text-rose-600">*</span></label>
                    <select name="rombel_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($allRombels->sortBy(fn ($r) => ($r->jenis_rombel === 'reguler' ? '0_' : '1_').$r->nama) as $r)
                            <option value="{{ $r->id }}" @selected((int) old('rombel_id') === $r->id)>
                                {{ $r->nama }} ({{ $r->jenis_rombel === 'reguler' ? 'Reguler' : ($r->jenis_rombel === 'matpel_pilihan' ? 'Mapel Pilihan' : 'Ekskul') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">NISN (Opsional)</label>
                    <input type="text" name="nisn" value="{{ old('nisn') }}" placeholder="Kosongkan jika belum ada"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">NIPD / NIS (Opsional)</label>
                    <input type="text" name="nipd" value="{{ old('nipd') }}" placeholder="Kosongkan jika belum ada"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Alamat Lengkap</label>
                    <input type="text" name="alamat_jalan" value="{{ old('alamat_jalan') }}" placeholder="Alamat tempat tinggal siswa..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Orang Tua (Ayah / Wali)</label>
                    <input type="text" name="nama_ayah" value="{{ old('nama_ayah') }}" placeholder="Nama ayah / orang tua..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Ibu (Opsional)</label>
                    <input type="text" name="nama_ibu" value="{{ old('nama_ibu') }}" placeholder="Nama ibu..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Pekerjaan Orang Tua</label>
                    <input type="text" name="pekerjaan_ortu" value="{{ old('pekerjaan_ortu') }}" placeholder="Contoh: Wiraswasta / Petani / Karyawan"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                <button type="button" onclick="closeManualSiswaModal()"
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold">
                    Batal
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold">
                    <x-icon name="save" />
                    <span>Simpan Siswa Baru</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openManualSiswaModal() {
        const modal = document.getElementById('manual-siswa-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeManualSiswaModal() {
        const modal = document.getElementById('manual-siswa-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function openRombelModal(id) {
        const modal = document.getElementById('rombel-modal-' + id);
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeRombelModal(id) {
        const modal = document.getElementById('rombel-modal-' + id);
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        @if(session('open_rombel_id'))
            openRombelModal({{ (int) session('open_rombel_id') }});
        @endif
    });
</script>
@endsection
