@if(!empty($h5Warning['active']))
    <div class="bg-rose-50 border-2 border-rose-400 text-rose-900 px-4 py-3.5 rounded-xl flex flex-wrap items-center justify-between gap-3 shadow-sm no-print">
        <div class="flex items-start gap-3">
            <div class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-xs font-bold tracking-wide shrink-0 mt-0.5">
                {{ $h5Warning['badge'] }}
            </div>
            <div>
                <div class="font-bold text-sm text-rose-900">{{ $h5Warning['headline'] }}</div>
                <div class="text-xs text-rose-800 mt-0.5">{{ $h5Warning['detail'] }}</div>
            </div>
        </div>
        <a href="{{ route('status-penilaian.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shrink-0">
            <x-icon name="chart" class="w-3.5 h-3.5" />
            <span>Cek Status Penilaian</span>
        </a>
    </div>
@endif
