<div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <label class="text-xs font-semibold text-slate-600">Pilih Kelas / Rombel:</label>
        <select name="rombel_id" onchange="this.form.submit()"
                class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-medium">
            @forelse($rombels as $r)
                <option value="{{ $r->id }}" @selected($selectedRombel?->id === $r->id)>
                    {{ $r->nama }} ({{ $r->anggota_rombels_count }} Siswa) &mdash; Walas: {{ $r->waliKelas?->nama ?? '-' }}
                </option>
            @empty
                <option value="">Belum ada rombel</option>
            @endforelse
        </select>
    </form>

    @if(isset($actionButton))
        <div>{!! $actionButton !!}</div>
    @endif
</div>
