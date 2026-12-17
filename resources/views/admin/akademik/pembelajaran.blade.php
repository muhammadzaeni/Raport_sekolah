@extends('layouts.app')

@section('title', 'Mapel & Pembelajaran - Raport SMAS MANBAUL HUDA')
@section('header', 'Mata Pelajaran & Pembelajaran')

@section('content')
<div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    <a href="{{ route('admin.akademik.pembelajaran') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold bg-sky-600 text-white">
        <x-icon name="book" />
        <span>Data Pembelajaran Aktif</span>
    </a>
    <a href="{{ route('admin.akademik.mapping-rapor') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">
        <x-icon name="map" />
        <span>Data Mapping Raport</span>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Pembelajaran Aktif (per tingkat X, XI, XII) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="font-semibold text-slate-800 mb-1">Tambah Data Pembelajaran Aktif</h2>
        <p class="text-xs text-slate-500 mb-4">Pilih tingkat kelas (X, XI, XII), mata pelajaran, dan nama guru mengajar. Otomatis diterapkan ke seluruh kelas pada tingkat tersebut.</p>

        <form action="{{ route('admin.akademik.pembelajaran.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tingkat Kelas <span class="text-rose-600">*</span></label>
                <select name="tingkat" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih Tingkat Kelas --</option>
                    <option value="10" @selected(old('tingkat', $tingkat) === '10')>Kelas X (Tingkat 10)</option>
                    <option value="11" @selected(old('tingkat', $tingkat) === '11')>Kelas XI (Tingkat 11)</option>
                    <option value="12" @selected(old('tingkat', $tingkat) === '12')>Kelas XII (Tingkat 12)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Mata Pelajaran</label>
                <select id="form-mapel-select" name="mata_pelajaran_id" onchange="toggleNewMapelFields()"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    @foreach($mapels as $m)
                        <option value="{{ $m->id }}" @selected(old('mata_pelajaran_id') == $m->id)>
                            {{ $m->nama }} ({{ $m->kelompok }})
                        </option>
                    @endforeach
                    <option value="__new__" @selected(old('mata_pelajaran_id') === '__new__')>+ Tambah Mata Pelajaran Baru / Muatan Lokal</option>
                </select>
            </div>

            <div id="new-mapel-fields" class="hidden space-y-3 p-3 rounded-lg bg-slate-50 border border-slate-200">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Mata Pelajaran Baru</label>
                    <input type="text" name="nama_mapel_baru" value="{{ old('nama_mapel_baru') }}"
                           placeholder="Contoh: Bahasa Arab / Kitab Kuning / Tahfidz"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kelompok Mapel</label>
                    <select name="kelompok" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="Mata Pelajaran Wajib">Mata Pelajaran Wajib</option>
                        <option value="Mata Pelajaran Pilihan">Mata Pelajaran Pilihan</option>
                        <option value="Muatan Lokal" selected>Muatan Lokal</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Nama Guru Mengajar</label>
                <select name="gtk_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih Guru --</option>
                    @foreach($gtks as $g)
                        <option value="{{ $g->id }}" @selected((int) old('gtk_id') === $g->id)>{{ $g->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">KKTP / KKM</label>
                <input type="number" name="kkp" value="{{ old('kkp', 75) }}" min="50" max="100" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold">
                <x-icon name="plus" />
                <span>Simpan Pembelajaran Aktif</span>
            </button>
        </form>
    </div>

    <!-- Daftar Pembelajaran Aktif dengan Filter Tingkat X, XI, XII -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-slate-800">Daftar Pembelajaran Aktif</h2>
                <p class="text-xs text-slate-500">Pilih tingkat kelas X, XI, atau XII untuk menyaring data pembelajaran.</p>
            </div>

            <div class="flex flex-wrap gap-1.5 text-xs">
                <a href="{{ route('admin.akademik.pembelajaran') }}"
                   class="px-3 py-1.5 rounded-lg border {{ $tingkat === '' && !$rombelId ? 'bg-slate-800 text-white border-slate-800 font-semibold' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    Semua
                </a>
                <a href="{{ route('admin.akademik.pembelajaran', ['tingkat' => '10']) }}"
                   class="px-3 py-1.5 rounded-lg border {{ $tingkat === '10' ? 'bg-sky-600 text-white border-sky-600 font-semibold' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    Kelas X
                </a>
                <a href="{{ route('admin.akademik.pembelajaran', ['tingkat' => '11']) }}"
                   class="px-3 py-1.5 rounded-lg border {{ $tingkat === '11' ? 'bg-sky-600 text-white border-sky-600 font-semibold' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    Kelas XI
                </a>
                <a href="{{ route('admin.akademik.pembelajaran', ['tingkat' => '12']) }}"
                   class="px-3 py-1.5 rounded-lg border {{ $tingkat === '12' ? 'bg-sky-600 text-white border-sky-600 font-semibold' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    Kelas XII
                </a>
            </div>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            @if($tingkat !== '')
                <input type="hidden" name="tingkat" value="{{ $tingkat }}">
            @endif
            <select name="rombel_id" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                <option value="">Semua Rombel / Kelas</option>
                @foreach($rombels as $r)
                    @if($tingkat === '' || $r->tingkat_pendidikan_id === $tingkat)
                        <option value="{{ $r->id }}" @selected($rombelId === $r->id)>{{ $r->nama }}</option>
                    @endif
                @endforeach
            </select>
            <button type="submit" class="hidden" aria-hidden="true">Filter Kelas</button>
        </form>

        <x-per-page-bar :paginator="$pembelajarans" position="top" />

        <div class="overflow-x-auto">
            <table data-server-paginated="true" class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Rombel</th>
                        <th class="px-3 py-2">Mata Pelajaran</th>
                        <th class="px-3 py-2">Kelompok</th>
                        <th class="px-3 py-2">Guru Mengajar</th>
                        <th class="px-3 py-2 text-center">KKTP</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pembelajarans as $p)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $p->rombel->nama }}</td>
                            <td class="px-3 py-2">{{ $p->mataPelajaran->nama }}</td>
                            <td class="px-3 py-2 text-xs">{{ $p->mataPelajaran->kelompok }}</td>
                            <td class="px-3 py-2 text-xs">{{ $p->gtk?->nama ?? '-' }}</td>
                            <td class="px-3 py-2 text-xs text-center">{{ $p->kkp }}</td>
                            <td class="px-3 py-2 text-right">
                                <form action="{{ route('admin.akademik.pembelajaran.destroy', $p) }}" method="POST"
                                      onsubmit="return confirm('Hapus pembelajaran {{ addslashes($p->mataPelajaran->nama) }} di {{ addslashes($p->rombel->nama) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded text-xs font-medium">
                                        <x-icon name="trash" class="w-3.5 h-3.5" />
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-6 text-center text-slate-400">Belum ada pembelajaran untuk filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-per-page-bar :paginator="$pembelajarans" position="bottom" />
        <div class="mt-4">{{ $pembelajarans->links() }}</div>
    </div>
</div>

<script>
    function toggleNewMapelFields() {
        const val = document.getElementById('form-mapel-select').value;
        const box = document.getElementById('new-mapel-fields');
        if (val === '__new__') {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        toggleNewMapelFields();
    });
</script>
@endsection
