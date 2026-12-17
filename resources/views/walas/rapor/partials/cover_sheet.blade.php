@php($siswa = $anggota->siswa)
@php($rombel = $anggota->rombel)
@php($alamatLengkap = $sekolah?->alamat_jalan && str_contains($sekolah->alamat_jalan, 'Tanjungsari') ? $sekolah->alamat_jalan : 'Jl.Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841')
<div class="max-w-[186mm] mx-auto bg-white p-10 shadow-lg print:shadow-none print:p-6 min-h-[258mm] flex flex-col justify-between border-4 border-double border-slate-800">
    <div class="text-center space-y-5 pt-6">
        <div class="space-y-1">
            <div class="text-2xl font-extrabold uppercase tracking-widest text-slate-900">RAPOR</div>
            <div class="text-lg font-bold uppercase tracking-wide text-slate-800">PESERTA DIDIK</div>
            <div class="text-base font-semibold uppercase tracking-wide text-slate-700">SEKOLAH MENENGAH ATAS (SMA)</div>
            <div class="text-sm font-medium uppercase text-slate-600">KURIKULUM MERDEKA</div>
        </div>

        @if(file_exists(public_path('images/logo-sekolah.jpg')))
            <div class="pt-4">
                <img src="{{ asset('images/logo-sekolah.jpg') }}" alt="Logo Sampul Sekolah" class="w-40 h-40 object-contain mx-auto">
            </div>
        @endif
    </div>

    <div class="my-8 flex flex-col items-center space-y-3">
        <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold">Nama Peserta Didik</div>
        <div class="border-2 border-slate-800 rounded-lg px-8 py-3 min-w-[340px] text-center font-bold text-base uppercase text-slate-900">
            {{ $siswa?->nama ?? '-' }}
        </div>

        <div class="text-xs uppercase tracking-wider text-slate-500 font-semibold pt-3">NISN / NIPD</div>
        <div class="border-2 border-slate-800 rounded-lg px-8 py-2.5 min-w-[280px] text-center font-mono font-bold text-sm text-slate-900">
            {{ $siswa?->nisn ?: '-' }} / {{ $siswa?->nipd ?: '-' }}
        </div>

        <div class="text-xs text-slate-600 pt-2">
            Kelas {{ $rombel?->display_nama ?? '-' }} &bull; Tahun Pelajaran {{ $rombel?->tahunAjaran?->tahun_ajaran ?? '-' }}
        </div>
    </div>

    <div class="text-center space-y-1 pb-4">
        <div class="font-bold text-sm uppercase text-slate-900">{{ $sekolah?->nama ?? 'SMAS Manbaul Huda' }}</div>
        <div class="text-xs text-slate-600">{{ $alamatLengkap }}</div>
        <div class="text-xs text-slate-600">
            NPSN: {{ $sekolah?->npsn ?? $setting->npsn ?? '-' }} &bull; Email: {{ $sekolah?->email ?: 'smamanbaulhuda17@gmail.com' }}
        </div>
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-700 pt-2">
            KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI
        </div>
    </div>
</div>
