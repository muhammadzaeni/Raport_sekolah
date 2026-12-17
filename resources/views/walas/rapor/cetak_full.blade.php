<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - Raport SMAS MANBAUL HUDA</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        @media print {
            .no-print { display: none !important; }
            html, body { width: 100%; margin: 0; padding: 0; background: #fff !important; font-size: 11px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .page-break { page-break-after: always; break-after: page; }
        }
    </style>
</head>
<body class="bg-slate-200 text-slate-900 py-6 print:py-0">
<div class="max-w-[186mm] mx-auto mb-6 flex flex-wrap justify-between items-center gap-3 no-print">
    <div>
        <a href="javascript:history.back()" class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-sm font-medium">&larr; Kembali</a>
        <span class="ml-3 text-sm font-semibold text-slate-700">{{ $title }}</span>
    </div>
    <button onclick="window.print()" class="px-5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-semibold shadow">
        Cetak / Simpan PDF (A4)
    </button>
</div>

@forelse($sheets as $sheet)
    <!-- 1. Cover Raport -->
    <div class="mb-8 print:mb-0 page-break">
        @include('walas.rapor.partials.cover_sheet', $sheet)
    </div>

    <!-- 2. Biodata Siswa -->
    <div class="mb-8 print:mb-0 page-break">
        @include('laporan.partials.biodata_sheet', $sheet)
    </div>

    <!-- 3. Nilai Raport -->
    <div class="{{ ! $loop->last ? 'mb-8 print:mb-0 page-break' : '' }}">
        @include('walas.rapor.partials.rapor_sheet', $sheet)
    </div>
@empty
    <div class="max-w-[186mm] mx-auto bg-white p-8 rounded-xl text-center text-slate-500 text-sm">
        Belum ada data siswa di kelas ini.
    </div>
@endforelse
</body>
</html>
