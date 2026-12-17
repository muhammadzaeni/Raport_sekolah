@props(['paginator' => null, 'position' => 'top'])

@php($current = request('per_page', '10'))

@if($position === 'top')
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 mb-3">
        <div class="flex items-center gap-1.5">
            <span class="font-medium">Tampilkan:</span>
            @foreach(['10' => '10', '30' => '30', 'all' => 'Semua'] as $val => $label)
                <a href="{{ request()->fullUrlWithQuery(['per_page' => $val, 'page' => 1]) }}"
                   class="px-2.5 py-1 rounded-lg border font-semibold {{ $current === $val ? 'bg-sky-600 text-white border-sky-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        @if($paginator)
            <div>
                Menampilkan <strong>{{ $paginator->count() }}</strong> dari <strong>{{ $paginator->total() }}</strong> data
            </div>
        @endif
    </div>
@elseif($paginator && $paginator->hasMorePages())
    <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
        @if($current === '10')
            <a href="{{ request()->fullUrlWithQuery(['per_page' => '30', 'page' => 1]) }}"
               class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold">
                <span>Show More (30 Data)</span>
            </a>
        @endif
        <a href="{{ request()->fullUrlWithQuery(['per_page' => 'all', 'page' => 1]) }}"
           class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
            <span>Tampilkan Semua ({{ $paginator->total() }})</span>
        </a>
    </div>
@endif
