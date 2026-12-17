@php($alamatLengkap = $sekolah?->alamat_jalan && str_contains($sekolah->alamat_jalan, 'Tanjungsari') ? $sekolah->alamat_jalan : 'Jl.Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841')
<div class="border-b-2 border-slate-800 pb-3 text-center">
    @if($setting->kop_sekolah_path)
        <img src="{{ asset($setting->kop_sekolah_path) }}" alt="Kop Sekolah" class="w-full max-h-32 object-contain mx-auto mb-2">
    @else
        <h1 class="text-lg font-bold uppercase">{{ $sekolah?->nama ?? 'SMAS Manbaul Huda' }}</h1>
        <p class="text-xs text-slate-600">{{ $alamatLengkap }}</p>
        <p class="text-xs text-slate-600">
            NPSN: {{ $sekolah?->npsn ?? $setting->npsn ?? '-' }} &bull; Email: {{ $sekolah?->email ?: 'smamanbaulhuda17@gmail.com' }}
        </p>
    @endif
    <div class="mt-2 text-sm font-bold uppercase tracking-wide">{{ $heading }}</div>
</div>
