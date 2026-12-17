@extends('layouts.app')

@section('title', 'Koneksi & Sinkronisasi Dapodik - Raport SMAS MANBAUL HUDA')
@section('header', 'Koneksi Web Service & Sinkronisasi Dapodik')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Konfigurasi -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-semibold text-slate-800 mb-4">Pengaturan API Dapodik &amp; Identitas Sekolah</h2>
        <form action="{{ route('admin.dapodik.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Mode Koneksi</label>
                    <select name="mode_koneksi" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="direct_local" @selected($setting->mode_koneksi === 'direct_local')>Direct Lokal / LAN (Port 5774)</option>
                        <option value="sync_bridge" @selected($setting->mode_koneksi === 'sync_bridge')>Sync Bridge (untuk VPS Online)</option>
                        <option value="simulasi" @selected($setting->mode_koneksi === 'simulasi')>Mode Simulasi (Data Contoh SMAS Manbaul Huda)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Aplikasi di Dapodik</label>
                    <input type="text" name="nama_aplikasi" value="{{ old('nama_aplikasi', $setting->nama_aplikasi) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">URL Server Dapodik</label>
                    <input type="url" name="base_url" value="{{ old('base_url', $setting->base_url) }}" required
                           placeholder="http://localhost:5774"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">NPSN Sekolah</label>
                    <input type="text" name="npsn" value="{{ old('npsn', $setting->npsn) }}"
                           placeholder="Contoh: 20109999"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">
                        Token / Key Web Service Dapodik
                        @if($setting->token)
                            <span class="text-emerald-600">(Sudah tersimpan)</span>
                        @endif
                    </label>
                    <input type="password" name="token" value=""
                           placeholder="Kosongkan jika tidak ingin mengubah token"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kode Semester Aktif</label>
                    <input type="text" name="semester_id" value="{{ old('semester_id', $setting->semester_id) }}" required
                           placeholder="20261 (Ganjil) / 20262 (Genap)"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <hr class="border-slate-200 my-2">
            <h3 class="text-sm font-semibold text-slate-700">Upload Kop Sekolah &amp; Penandatangan Rapor</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Upload Gambar Kop Sekolah (JPG / PNG / WebP, maks 4MB)</label>
                    <input type="file" name="kop_sekolah" accept="image/jpeg,image/png,image/webp"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:bg-sky-50 file:text-sky-700 file:text-xs file:font-semibold hover:file:bg-sky-100">
                    @if($setting->kop_sekolah_path)
                        <div class="mt-2 p-3 rounded-lg border border-slate-200 bg-slate-50 space-y-2">
                            <div class="text-xs font-medium text-slate-600">Preview Kop Sekolah Saat Ini:</div>
                            <img src="{{ asset($setting->kop_sekolah_path) }}" alt="Kop Sekolah" class="max-h-28 object-contain border border-slate-200 bg-white p-1 rounded">
                            <label class="inline-flex items-center gap-2 text-xs text-rose-600 cursor-pointer">
                                <input type="checkbox" name="hapus_kop_sekolah" value="1" class="rounded border-slate-300 text-rose-600">
                                Hapus kop sekolah saat ini
                            </label>
                        </div>
                    @endif
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama Kepala Sekolah</label>
                    <input type="text" name="nama_kepsek" value="{{ old('nama_kepsek', $setting->nama_kepsek) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">NIP / NIY Kepala Sekolah</label>
                    <input type="text" name="nip_kepsek" value="{{ old('nip_kepsek', $setting->nip_kepsek) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Kota Rapor</label>
                    <input type="text" name="kota_rapor" value="{{ old('kota_rapor', $setting->kota_rapor) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Pembagian Rapor (Acuan Warning H-5)</label>
                    <input type="date" name="tanggal_rapor" value="{{ old('tanggal_rapor', optional($setting->tanggal_rapor)->format('Y-m-d')) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium rounded-lg">
                    <x-icon name="save" />
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Aksi Sinkronisasi -->
    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
            <h2 class="font-semibold text-slate-800">Eksekusi Sinkronisasi</h2>
            <p class="text-xs text-slate-500">
                Terakhir sinkron: <strong>{{ $setting->last_synced_at ? $setting->last_synced_at->format('d/m/Y H:i') : 'Belum pernah' }}</strong>
            </p>

            <form action="{{ route('admin.dapodik.test') }}" method="POST">
                @csrf
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2 px-4 rounded-lg border border-sky-600 text-sky-700 hover:bg-sky-50 text-sm font-medium">
                    <x-icon name="plug" />
                    <span>Tes Koneksi Dapodik</span>
                </button>
            </form>

            <form action="{{ route('admin.dapodik.sync') }}" method="POST">
                @csrf
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                    <x-icon name="sync" />
                    <span>Tarik Semua Data Dapodik</span>
                </button>
            </form>

            <div class="bg-slate-50 rounded-lg p-3 text-xs text-slate-600 space-y-1">
                <div class="font-semibold text-slate-700">Endpoint yang ditarik:</div>
                <div>1. <code class="text-sky-700">getSekolah</code></div>
                <div>2. <code class="text-sky-700">getGtk</code> (Guru & Staf)</div>
                <div>3. <code class="text-sky-700">getRombonganBelajar</code> (Kelas & Pembelajaran)</div>
                <div>4. <code class="text-sky-700">getPesertaDidik</code> (Siswa & Anggota Rombel)</div>
            </div>
        </div>

        <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-4 text-xs text-indigo-900 space-y-1.5">
            <div class="font-semibold">Siap Pindah ke VPS Online:</div>
            <p>Saat sudah di VPS, server lokal sekolah dapat mem-push data Dapodik ke endpoint:</p>
            <code class="block bg-white/80 p-2 rounded border border-indigo-200 break-all">POST /api/v1/dapodik-push</code>
            <p>dengan header <code class="bg-white/80 px-1 rounded">X-Sync-Secret</code> sesuai <code class="bg-white/80 px-1 rounded">.env</code>.</p>
        </div>
    </div>
</div>

<!-- Log -->
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h2 class="font-semibold text-slate-800 mb-3">Log Sinkronisasi</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-2">Waktu</th>
                    <th class="px-3 py-2">Oleh</th>
                    <th class="px-3 py-2">Endpoint</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2">Record</th>
                    <th class="px-3 py-2">Durasi</th>
                    <th class="px-3 py-2">Pesan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-3 py-2 text-xs text-slate-500">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="px-3 py-2 text-xs">{{ $log->user?->name ?? 'CLI / Bridge' }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $log->endpoint }}</td>
                        <td class="px-3 py-2">
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $log->status === 'success' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td class="px-3 py-2">{{ $log->records_processed }}</td>
                        <td class="px-3 py-2 text-xs">{{ $log->duration_ms }} ms</td>
                        <td class="px-3 py-2 text-xs text-slate-600">{{ $log->message }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-3 py-4 text-center text-slate-400 text-xs">Belum ada log.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
