<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Leger Kelas {{ $rombel->nama }} - Raport SMAS MANBAUL HUDA</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            html, body { width: 100%; margin: 0; padding: 0; background: #fff !important; font-size: 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-slate-200 text-slate-900 py-6 print:py-0">
<div class="max-w-[277mm] mx-auto mb-4 flex justify-between items-center px-4 no-print">
    <a href="javascript:history.back()" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-sm font-medium">&larr; Kembali</a>
    <button onclick="window.print()" class="px-5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold shadow">
        Cetak / Simpan PDF Leger (A4)
    </button>
</div>

<div class="max-w-[277mm] mx-auto bg-white p-6 shadow-lg print:shadow-none print:p-0 space-y-4">
    @include('laporan.partials.kop_sekolah', [
        'setting' => $setting,
        'sekolah' => $sekolah,
        'heading' => "Leger Nilai Peserta Didik Kelas {$rombel->nama}",
    ])

    <div class="flex flex-wrap justify-between text-xs">
        <div>Kelas / Fase: <strong>{{ $rombel->nama }} / Fase {{ $rombel->fase }}</strong> &bull; Wali Kelas: <strong>{{ $rombel->waliKelas?->nama_lengkap ?? '-' }}</strong></div>
        <div>Tahun Pelajaran: <strong>{{ $rombel->tahunAjaran?->tahun_ajaran }} ({{ $rombel->tahunAjaran?->semester }})</strong></div>
    </div>

    <table class="w-full text-[11px] border border-slate-800 border-collapse">
        <thead>
            <tr class="bg-slate-100">
                <th class="border border-slate-800 px-1.5 py-1 text-center">No</th>
                <th class="border border-slate-800 px-1.5 py-1">NISN</th>
                <th class="border border-slate-800 px-1.5 py-1 text-left">Nama Siswa</th>
                @foreach($data['pembelajarans'] as $p)
                    <th class="border border-slate-800 px-1 py-1 text-center">{{ $p->display_nama }}</th>
                @endforeach
                <th class="border border-slate-800 px-1.5 py-1 text-center">Jml</th>
                <th class="border border-slate-800 px-1.5 py-1 text-center">Rata2</th>
                <th class="border border-slate-800 px-1 py-1 text-center">S</th>
                <th class="border border-slate-800 px-1 py-1 text-center">I</th>
                <th class="border border-slate-800 px-1 py-1 text-center">A</th>
                <th class="border border-slate-800 px-1.5 py-1 text-center">Rank</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['legerRows'] as $row)
                <tr>
                    <td class="border border-slate-800 px-1.5 py-1 text-center">{{ $loop->iteration }}</td>
                    <td class="border border-slate-800 px-1.5 py-1 font-mono">{{ $row['siswa']?->nisn ?: '-' }}</td>
                    <td class="border border-slate-800 px-1.5 py-1 font-medium">{{ $row['siswa']?->nama ?? '-' }}</td>
                    @foreach($data['pembelajarans'] as $p)
                        <td class="border border-slate-800 px-1 py-1 text-center">{{ $row['scores'][$p->id] ?? '-' }}</td>
                    @endforeach
                    <td class="border border-slate-800 px-1.5 py-1 text-center font-bold">{{ $row['total_nilai'] }}</td>
                    <td class="border border-slate-800 px-1.5 py-1 text-center font-semibold">{{ $row['rata_rata'] }}</td>
                    <td class="border border-slate-800 px-1 py-1 text-center">{{ $row['catatan_walas']?->sakit ?? 0 }}</td>
                    <td class="border border-slate-800 px-1 py-1 text-center">{{ $row['catatan_walas']?->izin ?? 0 }}</td>
                    <td class="border border-slate-800 px-1 py-1 text-center">{{ $row['catatan_walas']?->tanpa_keterangan ?? 0 }}</td>
                    <td class="border border-slate-800 px-1.5 py-1 text-center font-bold">{{ $row['peringkat'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-8 pt-6 text-xs text-center">
        <div>
            <div>Mengetahui,</div>
            <div>Kepala Sekolah</div>
            <div class="h-14"></div>
            <div class="font-semibold underline">{{ $setting?->nama_kepsek_lengkap ?: ($sekolah?->kepala_sekolah ?: '..............................') }}</div>
            <div>NIP/NIY: {{ $setting->nip_kepsek ?: ($sekolah?->nip_kepsek ?: '-') }}</div>
        </div>
        <div>
            <div>{{ $setting?->titi_mangsa ?? ('Kab. Bogor, ' . now()->locale('id')->translatedFormat('d F Y')) }}</div>
            <div>Wali Kelas {{ $rombel->nama }}</div>
            <div class="h-14"></div>
            <div class="font-semibold underline">{{ $rombel->waliKelas?->nama_lengkap ?? '..............................' }}</div>
            <div>NIP/NIY: {{ $rombel->waliKelas?->nip ?: '-' }}</div>
        </div>
    </div>
</div>
</body>
</html>
