<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor - {{ $siswa->nama }}</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
            @bottom-right {
                content: "Halaman : " counter(page);
                font-size: 9pt;
                font-style: italic;
            }
        }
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
        Cetak / Simpan PDF (A4)
    </button>
</div>

@include('walas.rapor.partials.rapor_sheet', [
    'anggota' => $anggota,
    'siswa' => $siswa,
    'rombel' => $rombel,
    'sekolah' => $sekolah,
    'setting' => $setting,
    'pembelajaranGroups' => $pembelajaranGroups,
    'mappings' => $mappings,
    'nilaiMap' => $nilaiMap,
])
</body>
</html>
