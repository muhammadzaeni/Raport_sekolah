@extends('layouts.app')

@section('title', 'Input Nilai & TP Siswa - Raport SMAS MANBAUL HUDA')
@section('header', 'Input Nilai & TP Siswa (Semua Mapel)')

@section('content')
<div class="space-y-5">
    <!-- Filter Pencarian Siswa (Nama / NIPD / NISN & Tingkat Kelas) -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-slate-800">Cari &amp; Pilih Peserta Didik</h2>
                <p class="text-xs text-slate-500">Cari siswa berdasarkan Nama, NIPD/NIS, NISN, atau Tingkat Kelas untuk mengisi nilai &amp; TP seluruh mata pelajaran (khusus mapel &amp; TP, tanpa ekskul).</p>
            </div>
            <a href="{{ route('guru.tp.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-700 rounded-lg text-xs font-semibold">
                <x-icon name="map" class="w-3.5 h-3.5" />
                <span>Buka Input Tujuan Pembelajaran</span>
            </a>
        </div>

        <form method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-5">
                <label class="block text-xs font-medium text-slate-600 mb-1">Cari Nama / NIPD (NIS) / NISN</label>
                <input type="text" name="q" value="{{ $q }}" placeholder="Ketik nama siswa, NIPD/NIS, atau NISN..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Tingkat Kelas</label>
                <select name="tingkat" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Tingkat</option>
                    <option value="10" @selected($tingkat === '10')>Kelas X</option>
                    <option value="11" @selected($tingkat === '11')>Kelas XI</option>
                    <option value="12" @selected($tingkat === '12')>Kelas XII</option>
                </select>
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs font-medium text-slate-600 mb-1">Kelas / Rombel</label>
                <select name="rombel_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Semua Kelas</option>
                    @foreach($rombels as $r)
                        <option value="{{ $r->id }}" @selected($rombelId === $r->id)>
                            Kelas {{ $r->display_nama }} (Tingkat {{ $r->tingkat_pendidikan_id }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex gap-2">
                <button type="submit" class="hidden" aria-hidden="true">Cari</button>
                <a href="{{ route('admin.penilaian.index') }}"
                   class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-medium"
                   title="Reset Pencarian">
                    <x-icon name="refresh" class="w-3.5 h-3.5" />
                    <span>Reset Filter</span>
                </a>
            </div>
        </form>
    </div>

    <!-- Tabel Hasil Pencarian Siswa -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
        <h2 class="font-semibold text-slate-800">Daftar Siswa ({{ $anggotaList->total() }})</h2>
        <x-per-page-bar :paginator="$anggotaList" position="top" />
        <div class="overflow-x-auto">
            <table data-server-paginated="true" class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2 w-10">No</th>
                        <th class="px-3 py-2">Nama Siswa</th>
                        <th class="px-3 py-2">NISN / NIPD</th>
                        <th class="px-3 py-2">Kelas (Tingkat)</th>
                        <th class="px-3 py-2 text-center">Mapel Dinilai</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($anggotaList as $item)
                        @php($isSelected = $selectedAnggota && $selectedAnggota->id === $item->id)
                        <tr class="{{ $isSelected ? 'bg-sky-50/70' : '' }}">
                            <td class="px-3 py-2.5 text-xs text-slate-500">{{ $anggotaList->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-2.5 font-medium text-slate-800">{{ $item->siswa?->nama ?? '-' }}</td>
                            <td class="px-3 py-2.5 text-xs font-mono text-slate-500">{{ $item->siswa?->nisn ?: '-' }} / {{ $item->siswa?->nipd ?: '-' }}</td>
                            <td class="px-3 py-2.5 text-xs">
                                Kelas {{ $item->rombel?->display_nama ?? '-' }} (Tingkat {{ $item->rombel?->tingkat_pendidikan_id ?? '-' }})
                            </td>
                            <td class="px-3 py-2.5 text-center text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold bg-slate-100 text-slate-700">
                                    {{ $item->filled_nilais_count }} / {{ $item->rombel?->pembelajarans?->count() ?? 0 }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <a href="{{ route('admin.penilaian.index', array_merge(request()->only(['q', 'tingkat', 'rombel_id', 'page']), ['anggota_rombel_id' => $item->id])) }}#form-penilaian-siswa"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold {{ $isSelected ? 'bg-emerald-600 text-white' : 'bg-sky-600 hover:bg-sky-700 text-white' }}">
                                    <x-icon name="edit" class="w-3.5 h-3.5" />
                                    <span>{{ $isSelected ? 'Sedang Dipilih' : 'Input Nilai & TP' }}</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-6 text-center text-slate-400">Tidak ada siswa yang sesuai dengan filter pencarian.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-per-page-bar :paginator="$anggotaList" position="bottom" />
        <div class="mt-2">{{ $anggotaList->links() }}</div>
    </div>

    <!-- Form Input Nilai & TP Semua Mapel untuk 1 Siswa Terpilih -->
    @if($selectedAnggota)
        <div id="form-penilaian-siswa" class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <div class="text-xs uppercase tracking-wider text-sky-600 font-semibold">Input Nilai &amp; TP Siswa</div>
                    <h2 class="text-lg font-bold text-slate-800 mt-0.5">{{ $selectedAnggota->siswa?->nama ?? '-' }}</h2>
                    <p class="text-xs text-slate-500">
                        NISN: <span class="font-mono">{{ $selectedAnggota->siswa?->nisn ?: '-' }}</span>
                        &bull; NIPD/NIS: <span class="font-mono">{{ $selectedAnggota->siswa?->nipd ?: '-' }}</span>
                        &bull; Kelas <strong>{{ $selectedAnggota->rombel?->display_nama ?? '-' }}</strong> (Fase {{ $selectedAnggota->rombel?->fase ?? '-' }})
                    </p>
                </div>

                <div class="w-full sm:w-80">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">
                        Pilih Mata Pelajaran ({{ $mapelItems->count() }} Mapel di Kelas Ini)
                    </label>
                    <select id="admin-mapel-dropdown" onchange="filterAdminMapels(this.value)"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white font-medium">
                        <option value="">-- Semua Mata Pelajaran ({{ $mapelItems->count() }} Mapel) --</option>
                        @foreach($mapelItems as $item)
                            @php($p = $item['pembelajaran'])
                            <option value="{{ $p->id }}">
                                {{ $loop->iteration }}. {{ $item['display_nama'] }} ({{ $item['kelompok'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if($mapelItems->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">
                    Belum ada mata pelajaran aktif pada kelas <strong>{{ $selectedAnggota->rombel?->display_nama }}</strong>.
                </div>
            @else
                <form action="{{ route('admin.penilaian.save', $selectedAnggota) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="space-y-4">
                        @foreach($mapelItems as $item)
                            @php($pemb = $item['pembelajaran'])
                            @php($n = $item['nilai'])
                            <div class="admin-mapel-card border border-slate-200 rounded-xl p-4 space-y-3 bg-slate-50/40"
                                 data-pemb-id="{{ $pemb->id }}">
                                <input type="hidden" name="nilai[{{ $pemb->id }}][target_anggota_id]" value="{{ $item['target_anggota_id'] }}">

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-slate-800 text-sm">{{ $loop->iteration }}. {{ $item['display_nama'] }}</span>
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700">{{ $item['kelompok'] }}</span>
                                            @if($item['jenis_kelas'] === 'Mapel Pilihan')
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700">Mapel Pilihan</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 mt-0.5">
                                            Guru Pengampu: {{ $pemb->gtk?->nama ?? '-' }} &bull; KKTP: {{ $pemb->kkp }}
                                        </div>
                                    </div>
                                    <a href="{{ route('guru.tp.index', ['tingkat' => $selectedAnggota->rombel?->tingkat_pendidikan_id, 'mata_pelajaran_id' => $pemb->mata_pelajaran_id, 'pembelajaran_id' => $pemb->id]) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 rounded-lg text-xs font-medium">
                                        <x-icon name="map" class="w-3.5 h-3.5" />
                                        <span>Kelola TP Mapel Ini</span>
                                    </a>
                                </div>

                                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                                    <div class="lg:col-span-2">
                                        <label class="block text-xs font-medium text-slate-600 mb-1">Nilai Akhir (0-100)</label>
                                        <input type="number" min="0" max="100"
                                               name="nilai[{{ $pemb->id }}][nilai_akhir]"
                                               value="{{ old("nilai.{$pemb->id}.nilai_akhir", $n?->nilai_akhir) }}"
                                               placeholder="-"
                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold text-center bg-white">
                                    </div>

                                    <div class="lg:col-span-5 space-y-2 text-xs">
                                        @if($pemb->tujuanPembelajarans->isNotEmpty())
                                            <div>
                                                <div class="font-semibold text-emerald-700 mb-1">TP Tercapai Optimal:</div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($pemb->tujuanPembelajarans as $tp)
                                                        <label class="inline-flex items-center gap-1 bg-emerald-50 border border-emerald-200 px-2 py-1 rounded cursor-pointer" title="{{ $tp->deskripsi }}">
                                                            <input type="checkbox"
                                                                   name="nilai[{{ $pemb->id }}][tp_tercapai][]"
                                                                   value="{{ $tp->id }}"
                                                                   @checked(in_array($tp->id, $n?->tp_tercapai ?? [], true))>
                                                            <span class="font-semibold">{{ $tp->kode_tp }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div>
                                                <div class="font-semibold text-amber-700 mb-1">TP Perlu Bimbingan:</div>
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($pemb->tujuanPembelajarans as $tp)
                                                        <label class="inline-flex items-center gap-1 bg-amber-50 border border-amber-200 px-2 py-1 rounded cursor-pointer" title="{{ $tp->deskripsi }}">
                                                            <input type="checkbox"
                                                                   name="nilai[{{ $pemb->id }}][tp_perlu_bimbingan][]"
                                                                   value="{{ $tp->id }}"
                                                                   @checked(in_array($tp->id, $n?->tp_perlu_bimbingan ?? [], true))>
                                                            <span class="font-semibold">{{ $tp->kode_tp }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800">
                                                Belum ada Tujuan Pembelajaran (TP) untuk mapel ini. Klik <strong>Kelola TP Mapel Ini</strong> untuk menambah TP.
                                            </div>
                                        @endif
                                    </div>

                                    <div class="lg:col-span-5 space-y-2">
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Deskripsi Capaian (Otomatis jika kosong)</label>
                                            <textarea rows="2" name="nilai[{{ $pemb->id }}][deskripsi_tercapai]"
                                                      placeholder="Otomatis dari TP tercapai jika dikosongkan..."
                                                      class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">{{ $n?->deskripsi_tercapai }}</textarea>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Deskripsi Pendampingan (Otomatis jika kosong)</label>
                                            <textarea rows="2" name="nilai[{{ $pemb->id }}][deskripsi_bimbingan]"
                                                      placeholder="Otomatis dari TP perlu bimbingan jika dikosongkan..."
                                                      class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">{{ $n?->deskripsi_bimbingan }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold">
                            <x-icon name="save" />
                            <span>Simpan Nilai &amp; TP Siswa</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    @endif
</div>

<script>
    function filterAdminMapels(selectedPembId) {
        const cards = document.querySelectorAll('.admin-mapel-card');
        cards.forEach((card) => {
            if (!selectedPembId || card.getAttribute('data-pemb-id') === selectedPembId) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
    }
</script>
@endsection
