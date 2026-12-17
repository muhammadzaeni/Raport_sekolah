@php($alamatLengkap = $sekolah?->alamat_jalan && str_contains($sekolah->alamat_jalan, 'Tanjungsari') ? $sekolah->alamat_jalan : 'Jl.Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841')
@php($semesterAngka = strtolower((string) ($rombel->tahunAjaran->semester ?? '')) === 'genap' ? '2' : '1')
<div class="max-w-[186mm] mx-auto bg-white p-8 shadow-lg print:shadow-none print:p-0 text-slate-900">
    <table class="w-full border-collapse">
        <!-- Header Identitas yang Berulang di Setiap Halaman Cetak -->
        <thead class="table-header-group">
            <tr>
                <td class="pb-4">
                    <div class="grid grid-cols-12 gap-x-6 text-[11px] leading-relaxed">
                        <div class="col-span-7 space-y-0.5">
                            <div class="flex">
                                <span class="w-28 shrink-0">Nama Murid</span>
                                <span class="mr-2">:</span>
                                <span class="font-semibold uppercase">{{ $siswa->nama }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-28 shrink-0">NIS/NISN</span>
                                <span class="mr-2">:</span>
                                <span>{{ $siswa->nipd ?: '-' }} / {{ $siswa->nisn ?: '-' }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-28 shrink-0">Sekolah</span>
                                <span class="mr-2">:</span>
                                <span class="uppercase">{{ $sekolah?->nama ?? 'SMAS MANBAUL HUDA' }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-28 shrink-0">Alamat</span>
                                <span class="mr-2">:</span>
                                <span class="uppercase">{{ $alamatLengkap }}</span>
                            </div>
                        </div>

                        <div class="col-span-5 space-y-0.5">
                            <div class="flex">
                                <span class="w-24 shrink-0">Kelas</span>
                                <span class="mr-2">:</span>
                                <span>Kelas {{ $rombel->display_nama }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-24 shrink-0">Fase</span>
                                <span class="mr-2">:</span>
                                <span>{{ $rombel->fase }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-24 shrink-0">Semester</span>
                                <span class="mr-2">:</span>
                                <span>{{ $semesterAngka }}</span>
                            </div>
                            <div class="flex">
                                <span class="w-24 shrink-0">Tahun Ajaran</span>
                                <span class="mr-2">:</span>
                                <span>{{ $rombel->tahunAjaran->tahun_ajaran }}</span>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        </thead>

        <!-- Footer Baris Bawah per Halaman -->
        <tfoot class="table-footer-group">
            <tr>
                <td class="pt-3">
                    <div class="border-t border-slate-800 pt-1.5 flex items-center justify-between text-[10px] italic text-slate-700">
                        <span>Kelas {{ $rombel->display_nama }} &nbsp;|&nbsp; {{ strtoupper($siswa->nama) }} &nbsp;|&nbsp; {{ $siswa->nipd ?: ($siswa->nisn ?: '-') }}</span>
                        <span>{{ strtoupper($sekolah?->nama ?? 'SMAS MANBAUL HUDA') }}</span>
                    </div>
                </td>
            </tr>
        </tfoot>

        <!-- Isi Utama Laporan Hasil Belajar -->
        <tbody>
            <tr>
                <td class="space-y-4">
                    <div class="text-center text-sm font-bold uppercase tracking-wide py-1">
                        LAPORAN HASIL BELAJAR
                    </div>

                    <!-- Tabel Nilai Mata Pelajaran -->
                    <table class="w-full border border-slate-900 border-collapse text-[11px]">
                        <thead class="table-header-group">
                            <tr class="bg-slate-100 font-bold">
                                <th class="border border-slate-900 px-2 py-1.5 w-9 text-center">No</th>
                                <th class="border border-slate-900 px-2.5 py-1.5 w-44 text-left">Mata Pelajaran</th>
                                <th class="border border-slate-900 px-2 py-1.5 w-20 text-center">Nilai Akhir</th>
                                <th class="border border-slate-900 px-2.5 py-1.5 text-center">Capaian Kompetensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pembelajaranGroups as $kelompok => $items)
                                <tr class="font-bold bg-slate-50/70">
                                    <td colspan="4" class="border border-slate-900 px-2.5 py-1">{{ $kelompok }}</td>
                                </tr>
                                @foreach($items as $pemb)
                                    @php($nilai = $nilaiMap->get($pemb->id))
                                    @php($mapItem = $mappings->get($pemb->mata_pelajaran_id))
                                    <tr style="break-inside: avoid; page-break-inside: avoid;">
                                        <td class="border border-slate-900 px-2 py-2 text-center align-middle">{{ $loop->iteration }}</td>
                                        <td class="border border-slate-900 px-2.5 py-2 align-middle">
                                            {{ $mapItem ? ($mapItem->nama_lokal ?: $mapItem->nama_mapel) : $pemb->mataPelajaran->nama }}
                                        </td>
                                        <td class="border border-slate-900 px-2 py-2 text-center align-middle font-medium">
                                            {{ $nilai?->nilai_akhir ?? '-' }}
                                        </td>
                                        <td class="border border-slate-900 px-2.5 py-2 align-top leading-snug space-y-1">
                                            @if($nilai?->deskripsi_tercapai)
                                                <div>{{ $nilai->deskripsi_tercapai }}</div>
                                            @endif
                                            @if($nilai?->deskripsi_bimbingan)
                                                <div>{{ $nilai->deskripsi_bimbingan }}</div>
                                            @endif
                                            @if(!$nilai?->deskripsi_tercapai && !$nilai?->deskripsi_bimbingan)
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>

                    <!-- Kokurikuler -->
                    <div class="border border-slate-900 text-[11px] mt-4" style="break-inside: avoid; page-break-inside: avoid;">
                        <div class="bg-slate-100 border-b border-slate-900 py-1.5 text-center font-bold">
                            Kokurikuler
                        </div>
                        <div class="min-h-[48px] p-2.5"></div>
                    </div>

                    <!-- Ekstrakurikuler -->
                    <table class="w-full border border-slate-900 border-collapse text-[11px] mt-4" style="break-inside: avoid; page-break-inside: avoid;">
                        <thead>
                            <tr class="bg-slate-100 font-bold">
                                <th class="border border-slate-900 px-2 py-1.5 w-9 text-center">No</th>
                                <th class="border border-slate-900 px-2.5 py-1.5 w-64 text-center">Ekstrakurikuler</th>
                                <th class="border border-slate-900 px-2.5 py-1.5 text-center">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($anggota->nilaiEkskuls->isNotEmpty())
                                @foreach($anggota->nilaiEkskuls as $ne)
                                    <tr>
                                        <td class="border border-slate-900 px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                                        <td class="border border-slate-900 px-2.5 py-1.5">{{ $ne->ekstrakurikuler->nama }}</td>
                                        <td class="border border-slate-900 px-2.5 py-1.5">
                                            Predikat: <strong>{{ $ne->predikat }}</strong>{{ $ne->keterangan ? ' — '.$ne->keterangan : '' }}
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td class="border border-slate-900 px-2 py-1.5 text-center">1</td>
                                    <td class="border border-slate-900 px-2.5 py-1.5"></td>
                                    <td class="border border-slate-900 px-2.5 py-1.5"></td>
                                </tr>
                                <tr>
                                    <td class="border border-slate-900 px-2 py-1.5 text-center">2</td>
                                    <td class="border border-slate-900 px-2.5 py-1.5"></td>
                                    <td class="border border-slate-900 px-2.5 py-1.5"></td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                    <!-- Ketidakhadiran & Catatan Wali Kelas -->
                    <div class="grid grid-cols-12 gap-4 text-[11px] mt-4" style="break-inside: avoid; page-break-inside: avoid;">
                        <div class="col-span-5">
                            <table class="w-full border border-slate-900 border-collapse">
                                <thead>
                                    <tr class="bg-slate-100 font-bold">
                                        <th colspan="2" class="border border-slate-900 px-2.5 py-1.5 text-center">Ketidakhadiran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="border border-slate-900 px-2.5 py-1.5">Sakit</td>
                                        <td class="border border-slate-900 px-2.5 py-1.5 w-24">: &nbsp;{{ $anggota->catatanWalas?->sakit ?? 0 }} &nbsp;hari</td>
                                    </tr>
                                    <tr>
                                        <td class="border border-slate-900 px-2.5 py-1.5">Izin</td>
                                        <td class="border border-slate-900 px-2.5 py-1.5">: &nbsp;{{ $anggota->catatanWalas?->izin ?? 0 }} &nbsp;hari</td>
                                    </tr>
                                    <tr>
                                        <td class="border border-slate-900 px-2.5 py-1.5">Tanpa Keterangan</td>
                                        <td class="border border-slate-900 px-2.5 py-1.5">: &nbsp;{{ $anggota->catatanWalas?->tanpa_keterangan ?? 0 }} &nbsp;hari</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="col-span-7 border border-slate-900 flex flex-col">
                            <div class="bg-slate-100 border-b border-slate-900 py-1.5 text-center font-bold">
                                Catatan Wali Kelas
                            </div>
                            <div class="p-2.5 flex-1 leading-relaxed">
                                <div>{{ $anggota->catatanWalas?->catatan ?: 'Tetap semangat dan tingkatkan prestasi belajar.' }}</div>
                                @if(($anggota->catatanWalas?->status_naik_kelas ?? 'Belum Ditentukan') !== 'Belum Ditentukan')
                                    <div class="mt-2 font-semibold">Keputusan: {{ $anggota->catatanWalas->status_naik_kelas }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Tanggapan Orang Tua/Wali Murid -->
                    <div class="border border-slate-900 text-[11px] mt-4" style="break-inside: avoid; page-break-inside: avoid;">
                        <div class="bg-slate-100 border-b border-slate-900 py-1.5 text-center font-bold">
                            Tanggapan Orang Tua/Wali Murid
                        </div>
                        <div class="min-h-[64px] p-2.5"></div>
                    </div>

                    <!-- Tanda Tangan -->
                    <div class="grid grid-cols-3 gap-4 pt-6 text-[11px] text-center" style="break-inside: avoid; page-break-inside: avoid;">
                        <div class="pt-4">
                            <div>Orang Tua Murid</div>
                            <div class="h-16"></div>
                            <div class="tracking-widest">......................................</div>
                        </div>
                        <div class="pt-4">
                            <div>Mengetahui,</div>
                            <div>Kepala Sekolah</div>
                            <div class="h-12"></div>
                            <div class="font-bold underline">{{ $setting?->nama_kepsek_lengkap ?: ($sekolah?->kepala_sekolah ?: '..............................') }}</div>
                            <div>NIP/NIY: {{ $setting->nip_kepsek ?: ($sekolah?->nip_kepsek ?: '-') }}</div>
                        </div>
                        <div>
                            <div>{{ $setting?->titi_mangsa ?? ('Kab. Bogor, ' . now()->locale('id')->translatedFormat('d F Y')) }}</div>
                            <div>Wali Kelas</div>
                            <div class="h-16"></div>
                            <div class="font-bold underline">{{ $rombel->waliKelas?->nama_lengkap ?? '..............................' }}</div>
                            <div>NIP/NIY: {{ $rombel->waliKelas?->nip ?: '-' }}</div>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
