@extends('layouts.app')

@section('title', 'Identitas Siswa - Raport SMAS MANBAUL HUDA')
@section('header', 'Identitas & Edit Nama Siswa (Wali Kelas)')

@section('content')
@forelse($rombels as $rombel)
<div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
    <div>
        <h2 class="font-semibold text-slate-800">Rombel {{ $rombel->nama }} (Fase {{ $rombel->fase }})</h2>
        <p class="text-xs text-slate-500">Perbarui nama siswa (jika ada perbaikan ejaan), alamat, nama ayah, nama ibu, dan pekerjaan orang tua untuk biodata rapor.</p>
    </div>

    <form action="{{ route('walas.identitas.save', $rombel) }}" method="POST" class="space-y-4">
        @csrf
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 uppercase text-slate-600">
                    <tr>
                        <th class="px-2 py-2 w-8">No</th>
                        <th class="px-2 py-2 min-w-[190px]">Nama Siswa (Edit)</th>
                        <th class="px-2 py-2 min-w-[200px]">Alamat</th>
                        <th class="px-2 py-2 min-w-[150px]">Nama Ayah</th>
                        <th class="px-2 py-2 min-w-[150px]">Nama Ibu</th>
                        <th class="px-2 py-2 min-w-[160px]">Pekerjaan Orang Tua</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rombel->anggotaRombels->sortBy(fn ($a) => $a->siswa?->nama ?? '') as $anggota)
                        @php($s = $anggota->siswa)
                        <tr class="align-top">
                            <td class="px-2 py-2.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-2 py-2.5 space-y-1">
                                <input type="text" name="siswa[{{ $anggota->id }}][nama]" value="{{ $s?->nama }}" required
                                       class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs font-medium">
                                <div class="text-[11px] text-slate-400 font-mono">NISN: {{ $s?->nisn ?: '-' }}</div>
                            </td>
                            <td class="px-2 py-2.5">
                                <input type="text" name="siswa[{{ $anggota->id }}][alamat_jalan]" value="{{ $s?->alamat_jalan }}"
                                       placeholder="Alamat lengkap..."
                                       class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                            </td>
                            <td class="px-2 py-2.5">
                                <input type="text" name="siswa[{{ $anggota->id }}][nama_ayah]" value="{{ $s?->nama_ayah }}"
                                       placeholder="Nama ayah..."
                                       class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                            </td>
                            <td class="px-2 py-2.5">
                                <input type="text" name="siswa[{{ $anggota->id }}][nama_ibu]" value="{{ $s?->nama_ibu }}"
                                       placeholder="Nama ibu..."
                                       class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                            </td>
                            <td class="px-2 py-2.5">
                                <input type="text" name="siswa[{{ $anggota->id }}][pekerjaan_ortu]" value="{{ $s?->pekerjaan_ortu }}"
                                       placeholder="Contoh: Wiraswasta / Petani"
                                       class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                <x-icon name="save" />
                <span>Simpan Identitas Siswa {{ $rombel->nama }}</span>
            </button>
        </div>
    </form>
</div>
@empty
<div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-400 text-sm">
    Belum ada rombel perwalian yang terdaftar untuk akun Anda.
</div>
@endforelse
@endsection
