<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Ranking Kelas {{ $rombel->nama }} - Raport SMAS MANBAUL HUDA</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        @media print {
            .no-print { display: none !important; }
            html, body { width: 100%; margin: 0; padding: 0; background: #fff !important; font-size: 11px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="bg-slate-200 text-slate-900 py-6 print:py-0">
<div class="max-w-[186mm] mx-auto mb-4 flex justify-between items-center no-print">
    <a href="javascript:history.back()" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-sm font-medium">&larr; Kembali</a>
    <button onclick="window.print()" class="px-5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold shadow">
        Cetak / Simpan PDF Ranking (A4)
    </button>
</div>

<div class="max-w-[186mm] mx-auto bg-white p-8 shadow-lg print:shadow-none print:p-0 space-y-4">
    @include('laporan.partials.kop_sekolah', [
        'setting' => $setting,
        'sekolah' => $sekolah,
        'heading' => "Daftar Peringkat (Ranking) Siswa Kelas {$rombel->nama}",
    ])

    <div class="flex flex-wrap justify-between text-xs">
        <div>Kelas / Fase: <strong>{{ $rombel->nama }} / Fase {{ $rombel->fase }}</strong> &bull; Wali Kelas: <strong>{{ $rombel->waliKelas?->nama_lengkap ?? '-' }}</strong></div>
        <div>Tahun Pelajaran: <strong>{{ $rombel->tahunAjaran?->tahun_ajaran }} ({{ $rombel->tahunAjaran?->semester }})</strong></div>
    </div>

    <table class="w-full text-xs border border-slate-800 border-collapse">
        <thead>
            <tr class="bg-slate-100">
                <th class="border border-slate-800 px-2 py-1.5 w-16 text-center">Peringkat</th>
                <th class="border border-slate-800 px-2 py-1.5">NISN / NIPD</th>
                <th class="border border-slate-800 px-2 py-1.5 text-left">Nama Siswa</th>
                <th class="border border-slate-800 px-2 py-1.5 w-10 text-center">L/P</th>
                <th class="border border-slate-800 px-2 py-1.5 w-20 text-center">Mapel Dinilai</th>
                <th class="border border-slate-800 px-2 py-1.5 w-20 text-center">Jumlah</th>
                <th class="border border-slate-800 px-2 py-1.5 w-20 text-center">Rata-Rata</th>
                <th class="border border-slate-800 px-2 py-1.5">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['rankedRows'] as $row)
                <tr>
                    <td class="border border-slate-800 px-2 py-1.5 text-center font-bold">{{ $row['peringkat'] ?? '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 font-mono">{{ $row['siswa']?->nisn ?: '-' }} / {{ $row['siswa']?->nipd ?: '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 font-medium">{{ $row['siswa']?->nama ?? '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $row['siswa']?->jenis_kelamin ?? '-' }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 text-center">{{ $row['mapel_dinilai'] }} / {{ $data['pembelajarans']->count() }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 text-center font-bold">{{ $row['total_nilai'] }}</td>
                    <td class="border border-slate-800 px-2 py-1.5 text-center font-semibold">{{ $row['rata_rata'] }}</td>
                    <td class="border border-slate-800 px-2 py-1.5">{{ $row['catatan_walas']?->status_naik_kelas ?? '-' }}</td>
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
