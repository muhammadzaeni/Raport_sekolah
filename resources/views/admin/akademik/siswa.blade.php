@extends('layouts.app')

@section('title', 'Data Peserta Didik - Raport SMAS MANBAUL HUDA')
@section('header', 'Data Peserta Didik')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="flex items-center justify-between mb-4">
        <h2 class="font-semibold text-slate-800">Daftar Siswa ({{ $siswas->total() }})</h2>
        <form method="GET" class="flex items-center gap-2">
            <input type="text" name="q" value="{{ $q }}" placeholder="Ketik nama / NISN siswa..."
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs w-56">
            <button type="submit" class="hidden" aria-hidden="true">Cari</button>
            @if($q !== '')
                <a href="{{ route('admin.akademik.siswa') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs">
                    <x-icon name="refresh" class="w-3.5 h-3.5" />
                    <span>Reset</span>
                </a>
            @endif
        </form>
    </div>

    <x-per-page-bar :paginator="$siswas" position="top" />

    <div class="overflow-x-auto">
        <table data-server-paginated="true" class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-2">Nama Siswa</th>
                    <th class="px-3 py-2">NISN / NIPD</th>
                    <th class="px-3 py-2">L/P</th>
                    <th class="px-3 py-2">Rombel</th>
                    <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($siswas as $siswa)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $siswa->nama }}</td>
                        <td class="px-3 py-2 text-xs font-mono">{{ $siswa->nisn ?: '-' }} / {{ $siswa->nipd ?: '-' }}</td>
                        <td class="px-3 py-2">{{ $siswa->jenis_kelamin }}</td>
                        <td class="px-3 py-2 text-xs">
                            {{ $siswa->anggotaRombels->pluck('rombel.nama')->filter()->implode(', ') ?: '-' }}
                        </td>
                        <td class="px-3 py-2 text-right">
                            <form action="{{ route('admin.akademik.siswa.destroy', $siswa) }}" method="POST"
                                  onsubmit="return confirm('Hapus permanen siswa {{ addslashes($siswa->nama) }} beserta datanya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded text-xs">
                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada data siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-per-page-bar :paginator="$siswas" position="bottom" />
    <div class="mt-4">{{ $siswas->links() }}</div>
</div>
@endsection
