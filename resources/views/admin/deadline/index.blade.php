@extends('layouts.app')

@section('title', 'Alert & Titi Mangsa Rapor')
@section('header', 'Alert Batasan Waktu & Titi Mangsa Rapor')

@section('content')
@php
    $bulanList = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $currentDate = $setting->tanggal_rapor;
    $kotaRapor = old('kota_rapor', $setting->kota_rapor ?: 'Kab. Bogor');
    $selectedTanggal = (int) old('tanggal', $currentDate?->day ?? now()->day);
    $selectedBulan = (int) old('bulan', $currentDate?->month ?? now()->month);
    $selectedTahun = (int) old('tahun', $currentDate?->year ?? now()->year);

    $minYear = min(2024, $selectedTahun);
    $maxYear = max((int) now()->year + 5, $selectedTahun);

    $daysRemaining = $h5Warning['days_remaining'] ?? null;
@endphp

<div class="max-w-3xl space-y-6">
    @include('partials.h5-warning')

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-800">Alert Batasan Waktu (H-5) &amp; Titi Mangsa Rapor</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Tanggal yang ditetapkan di sini sekaligus menjadi tanggal titi mangsa yang tercetak pada kertas print akhir rapor, biodata, ranking, dan leger (A4).
                </p>
            </div>
            @if($currentDate)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Aktif: {{ $currentDate->format('d') }} {{ $bulanList[$currentDate->month] ?? $currentDate->format('m') }} {{ $currentDate->format('Y') }}
                    @if($daysRemaining !== null)
                        ({{ $daysRemaining >= 0 ? 'H-' . $daysRemaining : 'Terlewat ' . abs($daysRemaining) . ' hari' }})
                    @endif
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                    Belum Diatur (Alert Nonaktif)
                </span>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.deadline.update') }}" class="mt-5 space-y-5">
            @csrf

            <div>
                <label for="kota_rapor" class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1.5">
                    Kota / Tempat Titi Mangsa
                </label>
                <input type="text" id="kota_rapor" name="kota_rapor" value="{{ $kotaRapor }}" required maxlength="100"
                       placeholder="Contoh: Kab. Bogor"
                       class="w-full px-3 py-2.5 rounded-lg border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="tanggal" class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1.5">
                        Tanggal
                    </label>
                    <select id="tanggal" name="tanggal" required
                            class="w-full px-3 py-2.5 rounded-lg border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        @for($d = 1; $d <= 31; $d++)
                            <option value="{{ $d }}" @selected($selectedTanggal === $d)>{{ str_pad((string) $d, 2, '0', STR_PAD_LEFT) }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="bulan" class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1.5">
                        Bulan
                    </label>
                    <select id="bulan" name="bulan" required
                            class="w-full px-3 py-2.5 rounded-lg border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        @foreach($bulanList as $num => $nama)
                            <option value="{{ $num }}" @selected($selectedBulan === $num)>{{ $num }} - {{ $nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tahun" class="block text-xs font-semibold text-slate-600 uppercase tracking-wide mb-1.5">
                        Tahun
                    </label>
                    <select id="tahun" name="tahun" required
                            class="w-full px-3 py-2.5 rounded-lg border border-slate-300 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                        @for($y = $minYear; $y <= $maxYear; $y++)
                            <option value="{{ $y }}" @selected($selectedTahun === $y)>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-3 text-xs text-slate-700 flex flex-wrap items-center justify-between gap-2">
                <span class="font-medium text-slate-600">Preview Titi Mangsa di Kertas Cetak:</span>
                <strong id="titi-mangsa-preview" class="text-slate-900 text-sm">
                    {{ $kotaRapor }}, {{ str_pad((string) $selectedTanggal, 2, '0', STR_PAD_LEFT) }} {{ $bulanList[$selectedBulan] ?? '' }} {{ $selectedTahun }}
                </strong>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold">
                    <x-icon name="save" />
                    <span>Simpan Batasan Waktu &amp; Titi Mangsa</span>
                </button>
            </div>
        </form>

        @if($currentDate)
            <div class="mt-5 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-500">
                    Ingin menonaktifkan peringatan H-5? Hapus tanggal batasan waktu saat ini (titi mangsa cetak akan fallback ke tanggal hari ini).
                </div>
                <form method="POST" action="{{ route('admin.deadline.destroy') }}"
                      onsubmit="return confirm('Hapus alert batasan waktu ini? Peringatan H-5 akan dinonaktifkan.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
                        <x-icon name="trash" />
                        <span>Hapus Batasan Waktu</span>
                    </button>
                </form>
            </div>
        @endif
    </div>

    <div class="bg-sky-50 border border-sky-200 rounded-xl p-4 text-xs text-sky-900 space-y-1.5">
        <div class="font-bold text-sm text-sky-950">Cara Kerja Alert Batasan Waktu &amp; Titi Mangsa</div>
        <p>1. Peringatan (Alert H-5) otomatis muncul pada Dashboard dan menu Status Penilaian mulai <strong>5 hari sebelum</strong> tanggal yang ditetapkan hingga tanggal tersebut terlewati.</p>
        <p>2. Kota, Tanggal, Bulan, dan Tahun yang disimpan di sini otomatis tampil sebagai <strong>titi mangsa pembagian rapor</strong> pada halaman tanda tangan cetak Rapor, Biodata Siswa, Ranking, dan Leger (kertas <strong>A4</strong>).</p>
        <p>3. Jika tanggal batasan waktu dihapus, alert H-5 akan dinonaktifkan.</p>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const bulanMap = @json($bulanList);
    const kotaInput = document.getElementById('kota_rapor');
    const tglSelect = document.getElementById('tanggal');
    const blnSelect = document.getElementById('bulan');
    const thnSelect = document.getElementById('tahun');
    const previewEl = document.getElementById('titi-mangsa-preview');

    function updatePreview() {
        const kota = (kotaInput.value || '').trim() || 'Kab. Bogor';
        const tgl = String(tglSelect.value || '1').padStart(2, '0');
        const bln = bulanMap[Number(blnSelect.value)] || '';
        const thn = thnSelect.value || '';
        previewEl.textContent = `${kota}, ${tgl} ${bln} ${thn}`;
    }

    [kotaInput, tglSelect, blnSelect, thnSelect].forEach((el) => {
        el?.addEventListener('input', updatePreview);
        el?.addEventListener('change', updatePreview);
    });
});
</script>
@endpush
@endsection
