@extends('layouts.app')

@section('title', 'Data Mapping Raport - Raport SMAS MANBAUL HUDA')
@section('header', 'Data Mapping Raport')

@section('content')
<div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
    <a href="{{ route('admin.akademik.pembelajaran') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">
        <x-icon name="book" />
        <span>Data Pembelajaran Aktif</span>
    </a>
    <a href="{{ route('admin.akademik.mapping-rapor', ['tingkat' => $tingkat]) }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold bg-sky-600 text-white">
        <x-icon name="map" />
        <span>Data Mapping Raport</span>
    </a>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-semibold text-slate-800">Pilih Tingkat (Kelas) untuk Mapping Raport</h2>
            <p class="text-xs text-slate-500">Atur nama mapel, nama lokal, kelompok, dan nomor urut mata pelajaran yang tampil saat cetak raport.</p>
        </div>

        <form method="GET" class="flex flex-wrap items-center gap-2">
            <select name="tingkat" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-medium">
                <option value="">-- Pilih Tingkat (Kelas) --</option>
                <option value="10" @selected($tingkat === '10')>Kelas X (Tingkat 10)</option>
                <option value="11" @selected($tingkat === '11')>Kelas XI (Tingkat 11)</option>
                <option value="12" @selected($tingkat === '12')>Kelas XII (Tingkat 12)</option>
            </select>
            @if(in_array($tingkat, ['10', '11', '12'], true))
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 px-2">
                    <input type="checkbox" name="show_all" value="1" onchange="this.form.submit()" @checked($showAll)
                           class="rounded border-slate-300">
                    Tampilkan semua master mapel
                </label>
            @endif
        </form>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach(['10' => 'Kelas X', '11' => 'Kelas XI', '12' => 'Kelas XII'] as $kode => $label)
            <a href="{{ route('admin.akademik.mapping-rapor', ['tingkat' => $kode]) }}"
               class="px-4 py-2 rounded-lg text-sm font-semibold border transition {{ $tingkat === $kode ? 'bg-sky-600 text-white border-sky-600' : 'bg-slate-50 text-slate-700 border-slate-300 hover:bg-sky-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    @if(! in_array($tingkat, ['10', '11', '12'], true))
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
            Silakan pilih tingkat kelas terlebih dahulu (<strong>Kelas X</strong>, <strong>Kelas XI</strong>, atau <strong>Kelas XII</strong>) untuk menampilkan dan mengatur mapping raport.
        </div>
    @else
        <form action="{{ route('admin.akademik.mapping-rapor.save') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="tingkat" value="{{ $tingkat }}">

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-3 py-2 w-12 text-center">No</th>
                            <th class="px-3 py-2">Mapel</th>
                            <th class="px-3 py-2">Nama Mapel</th>
                            <th class="px-3 py-2">Nama Lokal</th>
                            <th class="px-3 py-2">Kelompok</th>
                            <th class="px-3 py-2 w-28 text-center">Nomor Urut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rows as $row)
                            @php($mapel = $row['mapel'])
                            <tr>
                                <td class="px-3 py-2.5 text-center text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="font-medium text-slate-800">{{ $mapel->nama }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">ID: {{ $mapel->mata_pelajaran_id }}</div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="text"
                                           name="mappings[{{ $mapel->id }}][nama_mapel]"
                                           value="{{ old("mappings.{$mapel->id}.nama_mapel", $row['nama_mapel']) }}"
                                           required
                                           class="w-full min-w-[200px] rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                </td>
                                <td class="px-3 py-2.5">
                                    <input type="text"
                                           name="mappings[{{ $mapel->id }}][nama_lokal]"
                                           value="{{ old("mappings.{$mapel->id}.nama_lokal", $row['nama_lokal']) }}"
                                           placeholder="Nama lokal / singkat di rapor..."
                                           class="w-full min-w-[180px] rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                </td>
                                <td class="px-3 py-2.5">
                                    <select name="mappings[{{ $mapel->id }}][kelompok]"
                                            class="w-full min-w-[190px] rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                        @foreach($kelompokOptions as $opt)
                                            <option value="{{ $opt }}" @selected(old("mappings.{$mapel->id}.kelompok", $row['kelompok']) === $opt)>
                                                {{ $opt }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <input type="number"
                                           min="1"
                                           max="999"
                                           name="mappings[{{ $mapel->id }}][nomor_urut]"
                                           value="{{ old("mappings.{$mapel->id}.nomor_urut", $row['nomor_urut']) }}"
                                           required
                                           class="w-20 rounded-lg border border-slate-300 px-2 py-1.5 text-xs text-center">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-6 text-center text-slate-400">
                                    Belum ada mata pelajaran untuk tingkat ini. Tambahkan pembelajaran terlebih dahulu atau centang "Tampilkan semua master mapel".
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($rows->isNotEmpty())
                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                        <x-icon name="save" />
                        <span>Simpan Mapping Raport</span>
                    </button>
                </div>
            @endif
        </form>
    @endif
</div>
@endsection
