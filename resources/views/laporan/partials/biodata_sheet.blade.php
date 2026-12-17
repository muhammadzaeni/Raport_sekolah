@php($siswa = $anggota->siswa)
@php($rombel = $anggota->rombel)
@php($alamatSekolah = $sekolah?->alamat_jalan && str_contains($sekolah->alamat_jalan, 'Tanjungsari') ? $sekolah->alamat_jalan : 'Jl.Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841')
<div class="max-w-[186mm] mx-auto bg-white p-8 shadow-lg print:shadow-none print:p-0 space-y-6">
    <!-- Kop & Logo Sekolah (hanya pada Cover & Biodata Siswa) -->
    <div class="border-b-2 border-slate-800 pb-3">
        @if($setting->kop_sekolah_path)
            <img src="{{ asset($setting->kop_sekolah_path) }}" alt="Kop Sekolah" class="w-full max-h-32 object-contain mx-auto mb-2">
        @else
            <div class="flex items-center justify-center gap-4">
                @if(file_exists(public_path('images/logo-sekolah.jpg')))
                    <img src="{{ asset('images/logo-sekolah.jpg') }}" alt="Logo Sekolah" class="w-16 h-16 object-contain shrink-0">
                @endif
                <div class="text-center">
                    <h1 class="text-lg font-bold uppercase">{{ $sekolah?->nama ?? 'SMAS Manbaul Huda' }}</h1>
                    <p class="text-xs text-slate-600">{{ $alamatSekolah }}</p>
                    <p class="text-xs text-slate-600">
                        NPSN: {{ $sekolah?->npsn ?? $setting->npsn ?? '-' }} &bull; Email: {{ $sekolah?->email ?: 'smamanbaulhuda17@gmail.com' }}
                    </p>
                </div>
            </div>
        @endif
        <div class="mt-2 text-center text-sm font-bold uppercase tracking-wide">Keterangan Tentang Diri Peserta Didik</div>
    </div>

    <table class="w-full text-xs border-collapse">
        <tbody>
            @php($fields = [
                '1. Nama Peserta Didik (Lengkap)' => $siswa?->nama ?: '-',
                '2. Nomor Induk / NISN' => ($siswa?->nipd ?: '-').' / '.($siswa?->nisn ?: '-'),
                '3. NIK' => $siswa?->nik ?: '-',
                '4. Tempat, Tanggal Lahir' => ($siswa?->tempat_lahir ?: '-').', '.($siswa?->tanggal_lahir ? $siswa->tanggal_lahir->translatedFormat('d F Y') : '-'),
                '5. Jenis Kelamin' => $siswa?->jenis_kelamin === 'L' ? 'Laki-laki' : ($siswa?->jenis_kelamin === 'P' ? 'Perempuan' : ($siswa?->jenis_kelamin ?: '-')),
                '6. Agama' => $siswa?->agama ?: '-',
                '7. Kelas / Fase' => ($rombel?->display_nama ?: '-').' / Fase '.($rombel?->fase ?: '-'),
                '8. Alamat Peserta Didik' => $siswa?->alamat_jalan ?: '-',
                '9. Sekolah Asal (SMP/MTs)' => $siswa?->sekolah_asal ?: '-',
                '10. Nama Orang Tua' => '',
                '    a. Ayah' => $siswa?->nama_ayah ?: '-',
                '    b. Ibu' => $siswa?->nama_ibu ?: '-',
                '11. Nama Wali Peserta Didik' => $siswa?->nama_wali ?: '-',
                '12. Pekerjaan Orang Tua / Wali' => $siswa?->pekerjaan_ortu ?: '-',
                '13. Nomor Telepon Rumah / HP' => $siswa?->no_telp_ortu ?: '-',
            ])
            @foreach($fields as $label => $value)
                <tr class="border-b border-slate-200">
                    <td class="py-2 pr-4 w-64 text-slate-700 font-medium whitespace-pre">{{ $label }}</td>
                    <td class="py-2 w-4 text-center">:</td>
                    <td class="py-2 font-semibold text-slate-900">{{ $value }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="flex justify-between items-end pt-8 text-xs">
        <div class="w-28 h-36 border border-slate-800 flex items-center justify-center text-slate-400 text-[11px] ml-8">
            Pas Foto 3x4
        </div>
        <div class="text-center mr-8">
            <div>{{ $setting?->titi_mangsa ?? ('Kab. Bogor, ' . now()->locale('id')->translatedFormat('d F Y')) }}</div>
            <div>Kepala Sekolah,</div>
            <div class="h-16"></div>
            <div class="font-semibold underline">{{ $setting?->nama_kepsek_lengkap ?: ($sekolah?->kepala_sekolah ?: '..............................') }}</div>
            <div>NIP/NIY: {{ $setting->nip_kepsek ?: ($sekolah?->nip_kepsek ?: '-') }}</div>
        </div>
    </div>
</div>
