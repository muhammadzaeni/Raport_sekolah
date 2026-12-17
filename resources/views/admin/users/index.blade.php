@extends('layouts.app')

@section('title', 'Tata Kelola User & Role - Raport SMAS MANBAUL HUDA')
@section('header', 'Tata Kelola User & Hak Akses (RBAC)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Panel Kiri: Edit Kepala Sekolah, Generate Dapodik, Tambah Manual -->
    <div class="space-y-4">
        <!-- Edit Kepala Sekolah -->
        <div class="bg-white rounded-xl border border-indigo-200 shadow-sm p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="font-semibold text-slate-800 flex items-center gap-2">
                        <x-icon name="shield" class="w-4 h-4 text-indigo-600" />
                        <span>Edit Kepala Sekolah</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Pembaruan nama, gelar, dan NIP Kepala Sekolah untuk tanda tangan rapor.
                    </p>
                </div>
            </div>

            <form action="{{ route('admin.users.kepsek') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Gelar Depan</label>
                        <input type="text" id="kepsek_gelar_depan" name="gelar_depan_kepsek"
                               value="{{ old('gelar_depan_kepsek', $setting->gelar_depan_kepsek) }}"
                               placeholder="Misal: H. / Dr."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Gelar Belakang</label>
                        <input type="text" id="kepsek_gelar_belakang" name="gelar_belakang_kepsek"
                               value="{{ old('gelar_belakang_kepsek', $setting->gelar_belakang_kepsek) }}"
                               placeholder="Misal: S.Pd., M.Pd."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Nama Kepala Sekolah</label>
                    <input type="text" id="kepsek_nama" name="nama_kepsek" required
                           value="{{ old('nama_kepsek', $setting->nama_kepsek ?: $sekolah?->kepala_sekolah) }}"
                           placeholder="Nama tanpa gelar atau lengkap"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">NIP / NIY Kepala Sekolah</label>
                    <input type="text" name="nip_kepsek"
                           value="{{ old('nip_kepsek', $setting->nip_kepsek ?: $sekolah?->nip_kepsek) }}"
                           placeholder="Kosongkan jika tidak ada"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="rounded-lg bg-indigo-50 border border-indigo-100 px-3 py-2 text-xs text-indigo-900">
                    <div class="text-[10px] uppercase tracking-wide text-indigo-600 font-semibold">Tampilan di Cetak Rapor:</div>
                    <div id="kepsek-preview" class="font-bold mt-0.5">
                        {{ $setting->nama_kepsek_lengkap ?: ($sekolah?->kepala_sekolah ?: '-') }}
                    </div>
                </div>

                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">
                    <x-icon name="save" />
                    <span>Simpan Kepala Sekolah</span>
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-semibold text-slate-800 mb-2">Generate Akun dari Dapodik</h2>
            <p class="text-xs text-slate-500 mb-3">
                Otomatis membuat akun untuk seluruh GTK (role <strong>Guru</strong> &amp; otomatis <strong>Wali Kelas</strong> sesuai rombel). Password awal GTK: <code class="bg-slate-100 px-1 rounded">guru12345</code>.
            </p>
            <form action="{{ route('admin.users.generate') }}" method="POST" class="space-y-3">
                @csrf
                <label class="flex items-center gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="include_siswa" value="1" class="rounded border-slate-300">
                    Sertakan generate akun Siswa (password: <code class="bg-slate-100 px-1 rounded">siswa12345</code>)
                </label>
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium">
                    <x-icon name="sync" />
                    <span>Generate Akun Otomatis</span>
                </button>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-semibold text-slate-800 mb-3">Tambah User Manual</h2>
            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-slate-600 mb-1">Role (bisa lebih dari satu)</label>
                    <div class="grid grid-cols-2 gap-1.5 text-xs">
                        @foreach($roles as $role)
                            <label class="flex items-center gap-1.5">
                                <input type="checkbox" name="roles[]" value="{{ $role->slug }}" class="rounded border-slate-300">
                                <span>{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 py-2 px-4 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-sm font-medium">
                    <x-icon name="plus" />
                    <span>Simpan User</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Tabel User -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 class="font-semibold text-slate-800">Daftar Pengguna ({{ $users->total() }})</h2>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Ketik nama / username..."
                       class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                <select name="role" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <option value="">Semua Role</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->slug }}" @selected($roleFilter === $role->slug)>{{ $role->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="hidden" aria-hidden="true">Filter</button>
                @if($search !== '' || $roleFilter !== '')
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs">
                        <x-icon name="refresh" class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </a>
                @endif
            </form>
        </div>

        <x-per-page-bar :paginator="$users" position="top" />

        <div class="overflow-x-auto">
            <table data-server-paginated="true" class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Pengguna &amp; Edit Gelar</th>
                        <th class="px-3 py-2">Multi-Role</th>
                        <th class="px-3 py-2">Status &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $user)
                        @php($walasRombels = $user->gtk?->rombelPerwalian?->where('jenis_rombel', 'reguler') ?? collect())
                        <tr>
                            <td class="px-3 py-3 align-top min-w-[240px]">
                                <div class="font-medium text-slate-800">{{ $user->nama_lengkap }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $user->username }}</div>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @if($user->ptk_id)
                                        <span class="inline-block px-1.5 py-0.5 text-[10px] rounded bg-sky-50 text-sky-700">Linked GTK Dapodik</span>
                                    @elseif($user->peserta_didik_id)
                                        <span class="inline-block px-1.5 py-0.5 text-[10px] rounded bg-amber-50 text-amber-700">Linked Siswa Dapodik</span>
                                    @endif
                                    @if($walasRombels->isNotEmpty())
                                        <span class="inline-block px-1.5 py-0.5 text-[10px] rounded bg-indigo-50 text-indigo-700 font-medium">
                                            Walas {{ $walasRombels->pluck('nama')->implode(', ') }}
                                        </span>
                                    @endif
                                </div>

                                <!-- Edit Gelar Pengguna -->
                                <form action="{{ route('admin.users.gelar', $user) }}" method="POST"
                                      class="mt-2.5 p-2 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
                                    @csrf
                                    <div class="text-[11px] font-semibold text-slate-600">Edit Gelar (Tampil di Rapor Wali Kelas)</div>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="text" name="gelar_depan"
                                               value="{{ $user->effective_gelar_depan }}"
                                               placeholder="Gelar Depan (H. / Dr.)"
                                               class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                        <input type="text" name="gelar_belakang"
                                               value="{{ $user->effective_gelar_belakang }}"
                                               placeholder="Gelar Belakang (S.Pd.)"
                                               class="w-full rounded border border-slate-300 bg-white px-2 py-1 text-xs">
                                    </div>
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded text-xs font-medium">
                                        <x-icon name="edit" class="w-3.5 h-3.5" />
                                        <span>Simpan Gelar</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-3 py-3 align-top">
                                <form action="{{ route('admin.users.roles', $user) }}" method="POST" class="space-y-2">
                                    @csrf
                                    <div class="flex flex-wrap gap-2 text-xs">
                                        @php($userRoleSlugs = $user->roles->pluck('slug')->all())
                                        @foreach($roles as $role)
                                            <label class="inline-flex items-center gap-1 bg-slate-50 border border-slate-200 px-2 py-0.5 rounded">
                                                <input type="checkbox" name="roles[]" value="{{ $role->slug }}"
                                                       @checked(in_array($role->slug, $userRoleSlugs, true))>
                                                <span>{{ $role->slug }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 bg-sky-600 hover:bg-sky-700 text-white rounded text-xs">
                                        <x-icon name="save" class="w-3.5 h-3.5" />
                                        <span>Simpan Role</span>
                                    </button>
                                </form>
                            </td>
                            <td class="px-3 py-3 align-top space-y-1.5">
                                <form action="{{ route('admin.users.toggle', $user) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-medium {{ $user->is_active ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-rose-100 text-rose-700 hover:bg-rose-200' }}">
                                        <x-icon name="shield" class="w-3.5 h-3.5" />
                                        <span>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </form>
                                <form action="{{ route('admin.users.reset-password', $user) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs bg-slate-100 hover:bg-slate-200 text-slate-700">
                                        <x-icon name="key" class="w-3.5 h-3.5" />
                                        <span>Reset Password</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-per-page-bar :paginator="$users" position="bottom" />
        <div class="mt-4">{{ $users->links() }}</div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const depan = document.getElementById('kepsek_gelar_depan');
    const nama = document.getElementById('kepsek_nama');
    const belakang = document.getElementById('kepsek_gelar_belakang');
    const preview = document.getElementById('kepsek-preview');

    function updateKepsekPreview() {
        const d = (depan?.value || '').trim();
        const n = (nama?.value || '').trim();
        const b = (belakang?.value || '').trim().replace(/^,\s*/, '');
        if (!n) {
            preview.textContent = '-';
            return;
        }
        let full = (d ? d + ' ' : '') + n;
        if (b) full += ', ' + b;
        preview.textContent = full;
    }

    [depan, nama, belakang].forEach((el) => el?.addEventListener('input', updateKepsekPreview));
});
</script>
@endpush
@endsection
