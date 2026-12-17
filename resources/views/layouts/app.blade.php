<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Raport SMAS MANBAUL HUDA')</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }

        @keyframes fadeBackdropIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes fadeBackdropOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        @keyframes popCardIn {
            0% { opacity: 0; transform: scale(0.88) translateY(14px); }
            100% { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes popCardOut {
            0% { opacity: 1; transform: scale(1) translateY(0); }
            100% { opacity: 0; transform: scale(0.9) translateY(10px); }
        }

        .notif-backdrop-enter { animation: fadeBackdropIn 0.25s ease-out forwards; }
        .notif-backdrop-exit { animation: fadeBackdropOut 0.2s ease-in forwards; }
        .notif-card-enter { animation: popCardIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .notif-card-exit { animation: popCardOut 0.2s ease-in forwards; }

        /* Animasi hover shadow & efek klik untuk semua tombol */
        button,
        a[class*="bg-"],
        a[class*="border"] {
            transition: transform 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        box-shadow 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        background-color 0.18s ease,
                        border-color 0.18s ease,
                        opacity 0.18s ease;
        }
        button:not(.nav-btn):hover,
        a[class*="bg-"]:hover,
        a[class*="border"]:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.28);
        }
        button:not(.nav-btn):active,
        a[class*="bg-"]:active,
        a[class*="border"]:active {
            transform: translateY(0) scale(0.96);
            box-shadow: 0 2px 6px -2px rgba(15, 23, 42, 0.22);
        }
        aside nav a:hover,
        button.nav-btn:hover {
            box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.45);
        }
        aside nav a:active,
        button.nav-btn:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside id="app-sidebar" class="w-64 bg-slate-900 text-slate-100 shrink-0 no-print transition-all duration-300 ease-in-out overflow-hidden">
        <div class="w-64 h-full flex flex-col">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-2">
                <div class="flex items-center gap-3 min-w-0">
                    @if(file_exists(public_path('images/logo-sekolah.jpg')))
                        <img src="{{ asset('images/logo-sekolah.jpg') }}" alt="Logo SMAS Manbaul Huda"
                             class="w-10 h-10 rounded-lg object-cover bg-white shrink-0 shadow">
                    @else
                        <div class="w-9 h-9 rounded-lg bg-sky-500 flex items-center justify-center font-bold text-white shadow shrink-0">
                            MH
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="font-bold text-xs tracking-wide leading-tight">Raport SMAS MANBAUL HUDA</div>
                        <div class="text-[11px] text-sky-300">Kurikulum Merdeka</div>
                    </div>
                </div>
                <button type="button" onclick="toggleSidebar()" title="Sembunyikan Sidebar"
                        class="nav-btn p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1.5 text-sm overflow-y-auto">
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-sky-600 text-white font-medium shadow-md' : 'text-slate-300 hover:bg-slate-800' }}">
                    <x-icon name="home" />
                    <span>Dashboard</span>
                </a>

                @if(auth()->user()->hasRole('admin'))
                    @php($adminOpen = request()->routeIs('admin.*') || request()->routeIs('guru.tp.*'))
                    <div class="pt-1">
                        <button type="button" onclick="toggleNavGroup('nav-admin')"
                                class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs uppercase tracking-wider font-semibold {{ $adminOpen ? 'bg-slate-800 text-sky-300' : 'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' }}">
                            <span class="flex items-center gap-2">
                                <x-icon name="shield" class="w-4 h-4 shrink-0" />
                                <span>Administrator</span>
                            </span>
                            <svg id="chevron-nav-admin" class="w-4 h-4 transition-transform {{ $adminOpen ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="nav-admin" class="mt-1 pl-2 space-y-1 {{ $adminOpen ? '' : 'hidden' }}">
                            <a href="{{ route('admin.dapodik.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.dapodik.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="plug" />
                                <span>Koneksi &amp; Sync Dapodik</span>
                            </a>
                            <a href="{{ route('admin.users.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.users.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="users" />
                                <span>Tata Kelola User &amp; Role</span>
                            </a>
                            <a href="{{ route('admin.akademik.rombel') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.akademik.rombel*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="building" />
                                <span>Data Rombel &amp; Wali Kelas</span>
                            </a>
                            <a href="{{ route('admin.akademik.pembelajaran') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.akademik.pembelajaran*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="book" />
                                <span>Mapel &amp; Pembelajaran</span>
                            </a>
                            <a href="{{ route('admin.akademik.mapping-rapor') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.akademik.mapping-rapor*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="map" />
                                <span>Data Mapping Raport</span>
                            </a>
                            <a href="{{ route('admin.akademik.siswa') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.akademik.siswa*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="user" />
                                <span>Data Peserta Didik</span>
                            </a>
                            <a href="{{ route('guru.tp.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('guru.tp.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="map" />
                                <span>Input Tujuan Pembelajaran</span>
                            </a>
                            <a href="{{ route('admin.penilaian.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.penilaian.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="edit" />
                                <span>Input Nilai Siswa</span>
                            </a>
                            <a href="{{ route('admin.deadline.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('admin.deadline.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="calendar" />
                                <span>Alert &amp; Titi Mangsa Rapor</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if(auth()->user()->hasRole(['admin', 'kepsek']))
                    @php($laporanOpen = request()->routeIs('laporan.*'))
                    <div class="pt-1">
                        <button type="button" onclick="toggleNavGroup('nav-laporan')"
                                class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs uppercase tracking-wider font-semibold {{ $laporanOpen ? 'bg-slate-800 text-sky-300' : 'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' }}">
                            <span class="flex items-center gap-2">
                                <x-icon name="print" />
                                <span>Cetak &amp; Laporan</span>
                            </span>
                            <svg id="chevron-nav-laporan" class="w-4 h-4 transition-transform {{ $laporanOpen ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="nav-laporan" class="mt-1 pl-2 space-y-1 {{ $laporanOpen ? '' : 'hidden' }}">
                            <a href="{{ route('laporan.raport.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('laporan.raport.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="document" />
                                <span>Cetak Nilai Raport</span>
                            </a>
                            <a href="{{ route('laporan.leger.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('laporan.leger.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="table" />
                                <span>Cetak Leger</span>
                            </a>
                            <a href="{{ route('laporan.ranking.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('laporan.ranking.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="trophy" />
                                <span>Cetak Ranking Per Kelas</span>
                            </a>
                            <a href="{{ route('laporan.biodata.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('laporan.biodata.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="id-card" />
                                <span>Cetak Biodata Siswa</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if(auth()->user()->hasRole(['admin', 'kepsek', 'guru', 'walas']))
                    @php($monitorOpen = request()->routeIs('status-penilaian.*'))
                    <div class="pt-1">
                        <button type="button" onclick="toggleNavGroup('nav-monitor')"
                                class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs uppercase tracking-wider font-semibold {{ $monitorOpen ? 'bg-slate-800 text-sky-300' : 'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' }}">
                            <span class="flex items-center gap-2">
                                <x-icon name="chart" />
                                <span>Monitoring</span>
                            </span>
                            <svg id="chevron-nav-monitor" class="w-4 h-4 transition-transform {{ $monitorOpen ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="nav-monitor" class="mt-1 pl-2 space-y-1 {{ $monitorOpen ? '' : 'hidden' }}">
                            <a href="{{ route('status-penilaian.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('status-penilaian.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="chart" />
                                <span>Status Penilaian</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if(auth()->user()->hasRole('guru'))
                    @php($guruOpen = request()->routeIs('guru.*'))
                    <div class="pt-1">
                        <button type="button" onclick="toggleNavGroup('nav-guru')"
                                class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs uppercase tracking-wider font-semibold {{ $guruOpen ? 'bg-slate-800 text-sky-300' : 'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' }}">
                            <span class="flex items-center gap-2">
                                <x-icon name="edit" />
                                <span>Guru Mata Pelajaran</span>
                            </span>
                            <svg id="chevron-nav-guru" class="w-4 h-4 transition-transform {{ $guruOpen ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="nav-guru" class="mt-1 pl-2 space-y-1 {{ $guruOpen ? '' : 'hidden' }}">
                            <a href="{{ route('guru.tp.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('guru.tp.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="map" />
                                <span>Input Tujuan Pembelajaran</span>
                            </a>
                            <a href="{{ route('guru.penilaian.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('guru.penilaian.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="edit" />
                                <span>Input Nilai Raport</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if(auth()->user()->hasRole('walas'))
                    @php($walasOpen = request()->routeIs('walas.*'))
                    <div class="pt-1">
                        <button type="button" onclick="toggleNavGroup('nav-walas')"
                                class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs uppercase tracking-wider font-semibold {{ $walasOpen ? 'bg-slate-800 text-sky-300' : 'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' }}">
                            <span class="flex items-center gap-2">
                                <x-icon name="users" />
                                <span>Wali Kelas</span>
                            </span>
                            <svg id="chevron-nav-walas" class="w-4 h-4 transition-transform {{ $walasOpen ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="nav-walas" class="mt-1 pl-2 space-y-1 {{ $walasOpen ? '' : 'hidden' }}">
                            <a href="{{ route('walas.identitas.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('walas.identitas.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="id-card" />
                                <span>Identitas &amp; Nama Siswa</span>
                            </a>
                            <a href="{{ route('walas.absensi.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('walas.absensi.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="calendar" />
                                <span>Absensi Siswa</span>
                            </a>
                            <a href="{{ route('walas.catatan.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('walas.catatan.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="document" />
                                <span>Catatan Wali Kelas</span>
                            </a>
                            <a href="{{ route('walas.rapor.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('walas.rapor.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="print" />
                                <span>Cetak Raport &amp; Laporan</span>
                            </a>
                        </div>
                    </div>
                @endif

                @if(auth()->user()->hasRole('pembina'))
                    @php($pembinaOpen = request()->routeIs('pembina.*'))
                    <div class="pt-1">
                        <button type="button" onclick="toggleNavGroup('nav-pembina')"
                                class="nav-btn w-full flex items-center justify-between px-3 py-2 rounded-lg text-xs uppercase tracking-wider font-semibold {{ $pembinaOpen ? 'bg-slate-800 text-sky-300' : 'text-slate-400 hover:bg-slate-800/70 hover:text-slate-200' }}">
                            <span class="flex items-center gap-2">
                                <x-icon name="star" />
                                <span>Pembina Ekskul</span>
                            </span>
                            <svg id="chevron-nav-pembina" class="w-4 h-4 transition-transform {{ $pembinaOpen ? 'rotate-180' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div id="nav-pembina" class="mt-1 pl-2 space-y-1 {{ $pembinaOpen ? '' : 'hidden' }}">
                            <a href="{{ route('pembina.ekskul.index') }}"
                               class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-[13px] {{ request()->routeIs('pembina.ekskul.*') ? 'bg-sky-600 text-white font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                                <x-icon name="star" />
                                <span>Input Nilai Ekskul</span>
                            </a>
                        </div>
                    </div>
                @endif
            </nav>

            <div class="px-4 py-3 border-t border-slate-800 text-[11px] text-slate-500 text-center">
                SMAS Manbaul Huda &bull; Kurikulum Merdeka
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 px-6 py-3 flex flex-wrap items-center justify-between gap-3 no-print">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleSidebar()" title="Tampilkan / Sembunyikan Menu Sidebar"
                        class="p-2 rounded-lg border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:border-sky-300 text-slate-700 hover:text-sky-700 shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-lg font-semibold text-slate-800 truncate">@yield('header', 'Dashboard')</h1>
                    <p class="text-xs text-slate-500 truncate">
                        {{ \App\Models\Sekolah::first()?->nama ?? 'SMAS Manbaul Huda' }}
                        &bull; Tahun Ajaran {{ \App\Models\TahunAjaran::active()?->tahun_ajaran ?? '-' }} ({{ \App\Models\TahunAjaran::active()?->semester ?? '-' }})
                    </p>
                </div>
            </div>

            <!-- Kanan Atas: Mode Koneksi (khusus Admin) + Nama User, Role & Tombol Logout -->
            <div class="flex flex-wrap items-center gap-3 text-xs shrink-0">
                @if(auth()->user()->hasRole('admin'))
                    @php($mode = \App\Models\DapodikSetting::current()->mode_koneksi)
                    <span class="px-2.5 py-1 rounded-full font-medium
                        {{ $mode === 'direct_local' ? 'bg-emerald-100 text-emerald-700' : ($mode === 'sync_bridge' ? 'bg-indigo-100 text-indigo-700' : 'bg-amber-100 text-amber-700') }}">
                        Mode: {{ strtoupper(str_replace('_', ' ', $mode)) }}
                    </span>
                @endif

                <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                    <div class="text-right leading-tight">
                        <div class="font-semibold text-slate-800">{{ auth()->user()->name }}</div>
                        <div class="mt-0.5 flex flex-wrap justify-end gap-1">
                            @foreach(auth()->user()->roles as $role)
                                <span class="px-1.5 py-0.5 rounded bg-sky-50 border border-sky-200 text-sky-700 text-[10px] font-semibold uppercase">{{ $role->slug }}</span>
                            @endforeach
                        </div>
                    </div>
                    <form id="auto-logout-form" action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 py-2 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                            <x-icon name="logout" class="w-4 h-4 shrink-0" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 p-6 space-y-5">
            @if(session('welcome_alert'))
                <div id="welcome-alert-box" class="bg-sky-50 border border-sky-300 text-sky-900 px-4 py-3 rounded-xl flex items-center justify-between gap-3 text-sm shadow-sm no-print">
                    <div class="font-semibold">{{ session('welcome_alert') }}</div>
                    <button type="button" onclick="document.getElementById('welcome-alert-box')?.remove()"
                            class="text-sky-700 hover:text-sky-950 font-bold px-2">&times;</button>
                </div>
            @endif

            @include('partials.h5-warning', [
                'h5Warning' => app(\App\Services\PenilaianProgressService::class)->getH5WarningForUser(auth()->user())
            ])

            @yield('content')
        </main>
    </div>
</div>

<!-- Pop-up Notifikasi CRUD Animasi (Berhasil / Error / Validasi) -->
@php($hasCrudNotif = session('success') || session('error') || $errors->any())
@if($hasCrudNotif)
    @php($isSuccessNotif = (bool) session('success') && ! session('error') && ! $errors->any())
    <div id="crud-notif-modal"
         onclick="if (event.target === this) closeCrudNotif()"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 no-print notif-backdrop-enter">
        <div id="crud-notif-card"
             class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md p-6 text-center space-y-4 notif-card-enter">
            <div class="mx-auto w-14 h-14 rounded-full flex items-center justify-center {{ $isSuccessNotif ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                @if($isSuccessNotif)
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                @else
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                    </svg>
                @endif
            </div>

            <div class="space-y-1.5">
                <h3 class="text-lg font-bold text-slate-800">
                    {{ $isSuccessNotif ? 'Berhasil!' : 'Perhatian!' }}
                </h3>
                @if(session('success'))
                    <p class="text-sm text-slate-600">{{ session('success') }}</p>
                @endif
                @if(session('error'))
                    <p class="text-sm text-rose-700">{{ session('error') }}</p>
                @endif
                @if($errors->any())
                    <ul class="text-xs text-rose-700 text-left bg-rose-50 border border-rose-200 rounded-lg p-3 list-disc list-inside space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="pt-1">
                <button type="button"
                        id="crud-notif-ok"
                        onclick="closeCrudNotif()"
                        class="w-full py-2.5 px-6 rounded-xl text-sm font-semibold text-white shadow inline-flex items-center justify-center gap-1.5 {{ $isSuccessNotif ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700' }}">
                    <x-icon name="save" />
                    <span>OK</span>
                </button>
            </div>
        </div>
    </div>
@endif

<script>
    function toggleNavGroup(id) {
        const group = document.getElementById(id);
        const chevron = document.getElementById('chevron-' + id);
        if (!group) return;
        group.classList.toggle('hidden');
        if (chevron) {
            chevron.classList.toggle('rotate-180');
        }
    }

    function applySidebarState(hidden) {
        const sidebar = document.getElementById('app-sidebar');
        if (!sidebar) return;
        if (hidden) {
            sidebar.classList.remove('w-64');
            sidebar.classList.add('w-0');
        } else {
            sidebar.classList.remove('w-0');
            sidebar.classList.add('w-64');
        }
    }

    function toggleSidebar() {
        const sidebar = document.getElementById('app-sidebar');
        if (!sidebar) return;
        const willHide = !sidebar.classList.contains('w-0');
        applySidebarState(willHide);
        try {
            localStorage.setItem('erapor_sidebar_hidden', willHide ? '1' : '0');
        } catch (e) {}
    }

    function closeCrudNotif() {
        const modal = document.getElementById('crud-notif-modal');
        const card = document.getElementById('crud-notif-card');
        if (!modal || modal.dataset.closing === '1') return;
        modal.dataset.closing = '1';

        modal.classList.remove('notif-backdrop-enter');
        modal.classList.add('notif-backdrop-exit');
        if (card) {
            card.classList.remove('notif-card-enter');
            card.classList.add('notif-card-exit');
        }

        setTimeout(() => {
            modal.remove();
        }, 210);
    }

    document.addEventListener('DOMContentLoaded', () => {
        try {
            if (localStorage.getItem('erapor_sidebar_hidden') === '1') {
                applySidebarState(true);
            }
        } catch (e) {}

        const okBtn = document.getElementById('crud-notif-ok');
        if (okBtn) {
            okBtn.focus();
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeCrudNotif();
                }
            });
        }

        // Universal Instant Search & Auto-Filter untuk semua form GET di seluruh menu & role
        try {
            const rawFocus = sessionStorage.getItem('erapor_live_focus');
            if (rawFocus) {
                sessionStorage.removeItem('erapor_live_focus');
                const focusData = JSON.parse(rawFocus);
                if (
                    focusData &&
                    focusData.path === window.location.pathname &&
                    Date.now() - (focusData.ts || 0) < 10000 &&
                    focusData.name
                ) {
                    const targetInput = document.querySelector(`form[method="GET" i] input[name="${CSS.escape(focusData.name)}"]`);
                    if (targetInput) {
                        targetInput.focus();
                        const len = (targetInput.value || '').length;
                        const s = Math.min(focusData.start ?? len, len);
                        const e = Math.min(focusData.end ?? len, len);
                        if (typeof targetInput.setSelectionRange === 'function') {
                            targetInput.setSelectionRange(s, e);
                        }
                    }
                }
            }
        } catch (e) {}

        document.querySelectorAll('form').forEach((form) => {
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method !== 'GET' || form.hasAttribute('data-no-auto-filter')) {
                return;
            }

            const submitGetForm = (focusEl = null) => {
                if (focusEl && focusEl.name) {
                    try {
                        sessionStorage.setItem('erapor_live_focus', JSON.stringify({
                            path: window.location.pathname,
                            name: focusEl.name,
                            start: focusEl.selectionStart ?? (focusEl.value || '').length,
                            end: focusEl.selectionEnd ?? (focusEl.value || '').length,
                            ts: Date.now(),
                        }));
                    } catch (e) {}
                }

                const namedBtn = form.querySelector('button[type="submit"][name]');
                if (namedBtn && typeof form.requestSubmit === 'function') {
                    form.requestSubmit(namedBtn);
                } else {
                    form.submit();
                }
            };

            form.querySelectorAll('select').forEach((sel) => {
                if (sel.hasAttribute('data-no-auto-submit')) return;
                const inlineOnchange = sel.getAttribute('onchange') || '';
                if (inlineOnchange.includes('form.submit')) return;

                sel.addEventListener('change', () => {
                    if (sel.name === 'tingkat') {
                        const rombelSel = form.querySelector('select[name="rombel_id"]');
                        if (rombelSel) {
                            rombelSel.value = '';
                        }
                    }
                    submitGetForm();
                });
            });

            form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((chk) => {
                const inlineOnchange = chk.getAttribute('onchange') || '';
                if (inlineOnchange.includes('form.submit')) return;
                chk.addEventListener('change', () => submitGetForm());
            });

            form.querySelectorAll('input[type="text"], input[type="search"], input:not([type])').forEach((inp) => {
                if (inp.hasAttribute('data-no-auto-submit')) return;
                let timer = null;
                let composing = false;
                const initialVal = inp.value;

                inp.addEventListener('compositionstart', () => { composing = true; });
                inp.addEventListener('compositionend', () => {
                    composing = false;
                    clearTimeout(timer);
                    timer = setTimeout(() => submitGetForm(inp), 350);
                });

                inp.addEventListener('input', () => {
                    if (composing) return;
                    clearTimeout(timer);
                    if (inp.value === initialVal) return;
                    timer = setTimeout(() => submitGetForm(inp), 380);
                });

                inp.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        clearTimeout(timer);
                    }
                });
            });
        });

        // Universal Show More (10, 30, Semua) untuk semua tabel non-server-paginated di semua menu & role
        document.querySelectorAll('table').forEach((table) => {
            if (table.dataset.serverPaginated === 'true' || table.dataset.noShowmore === 'true') {
                return;
            }
            const tbody = table.querySelector('tbody');
            if (!tbody) return;

            const rows = Array.from(tbody.children).filter((tr) => {
                if (tr.tagName !== 'TR') return false;
                const firstTd = tr.querySelector('td');
                if (tr.children.length === 1 && firstTd && firstTd.hasAttribute('colspan')) {
                    return false;
                }
                return true;
            });

            if (rows.length === 0) return;

            const hostContainer = table.closest('.overflow-x-auto') || table;
            const parent = hostContainer.parentElement;
            if (!parent) return;

            let currentLimit = 10;

            const topBar = document.createElement('div');
            topBar.className = 'flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 mb-2.5 no-print';

            const btnGroup = document.createElement('div');
            btnGroup.className = 'flex items-center gap-1.5';
            const lbl = document.createElement('span');
            lbl.className = 'font-medium';
            lbl.textContent = 'Tampilkan:';
            btnGroup.appendChild(lbl);

            const infoText = document.createElement('div');

            const bottomBar = document.createElement('div');
            bottomBar.className = 'mt-3 flex flex-wrap items-center justify-center gap-2 no-print';

            const optionDefs = [
                { val: 10, label: '10' },
                { val: 30, label: '30' },
                { val: Infinity, label: 'Semua' },
            ];
            const optionBtns = [];

            function renderTableRows() {
                const total = rows.length;
                const shown = Math.min(total, currentLimit);

                rows.forEach((tr, idx) => {
                    if (idx < currentLimit) {
                        tr.classList.remove('hidden');
                    } else {
                        tr.classList.add('hidden');
                    }
                });

                infoText.innerHTML = `Menampilkan <strong>${shown}</strong> dari <strong>${total}</strong> data`;

                optionBtns.forEach(({ val, btn }) => {
                    const active = currentLimit === val;
                    btn.className = active
                        ? 'px-2.5 py-1 rounded-lg border text-xs font-semibold bg-sky-600 text-white border-sky-600'
                        : 'px-2.5 py-1 rounded-lg border text-xs font-semibold bg-white text-slate-700 border-slate-300 hover:bg-slate-50';
                });

                bottomBar.innerHTML = '';
                if (shown < total) {
                    if (currentLimit < 30 && total > 10) {
                        const more30 = document.createElement('button');
                        more30.type = 'button';
                        more30.className = 'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold';
                        more30.textContent = 'Show More (30 Data)';
                        more30.onclick = () => { currentLimit = 30; renderTableRows(); };
                        bottomBar.appendChild(more30);
                    }
                    const showAllBtn = document.createElement('button');
                    showAllBtn.type = 'button';
                    showAllBtn.className = 'inline-flex items-center gap-1.5 px-4 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold';
                    showAllBtn.textContent = `Tampilkan Semua (${total})`;
                    showAllBtn.onclick = () => { currentLimit = Infinity; renderTableRows(); };
                    bottomBar.appendChild(showAllBtn);
                }
            }

            optionDefs.forEach(({ val, label }) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = label;
                btn.onclick = () => {
                    currentLimit = val;
                    renderTableRows();
                };
                optionBtns.push({ val, btn });
                btnGroup.appendChild(btn);
            });

            topBar.appendChild(btnGroup);
            topBar.appendChild(infoText);

            parent.insertBefore(topBar, hostContainer);
            hostContainer.insertAdjacentElement('afterend', bottomBar);
            renderTableRows();
        });
    });

    (function () {
        const logoutForm = document.getElementById('auto-logout-form');
        if (!logoutForm) return;

        // 1. Auto-logout jika tidak ada aktivitas selama 10 menit (600.000 ms)
        const IDLE_LIMIT_MS = 10 * 60 * 1000;
        let idleTimer = null;

        function resetIdleTimer() {
            clearTimeout(idleTimer);
            idleTimer = setTimeout(() => {
                logoutForm.submit();
            }, IDLE_LIMIT_MS);
        }

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach((evt) => {
            window.addEventListener(evt, resetIdleTimer, { passive: true });
        });
        resetIdleTimer();

        // 2. Deteksi jika semua tab aplikasi ditutup (meski browser tetap terbuka) -> paksa login ulang
        const TABS_KEY = 'erapor_open_tabs';
        const CLOSED_KEY = 'erapor_all_closed_at';
        const isFreshLogin = @json((bool) session('welcome_alert'));

        let tabId = sessionStorage.getItem('erapor_tab_id');
        if (isFreshLogin) {
            localStorage.removeItem(CLOSED_KEY);
        } else if (!tabId) {
            const closedAt = Number(localStorage.getItem(CLOSED_KEY) || 0);
            if (closedAt > 0 && (Date.now() - closedAt) > 2500) {
                localStorage.removeItem(CLOSED_KEY);
                logoutForm.submit();
                return;
            }
        }

        if (!tabId) {
            tabId = 'tab_' + Math.random().toString(36).slice(2) + '_' + Date.now();
            sessionStorage.setItem('erapor_tab_id', tabId);
        }

        function registerTab() {
            try {
                const tabs = JSON.parse(localStorage.getItem(TABS_KEY) || '{}');
                tabs[tabId] = Date.now();
                localStorage.setItem(TABS_KEY, JSON.stringify(tabs));
                localStorage.removeItem(CLOSED_KEY);
            } catch (e) {}
        }

        function unregisterTab() {
            try {
                const tabs = JSON.parse(localStorage.getItem(TABS_KEY) || '{}');
                delete tabs[tabId];
                const remaining = Object.keys(tabs).length;
                localStorage.setItem(TABS_KEY, JSON.stringify(tabs));
                if (remaining === 0) {
                    localStorage.setItem(CLOSED_KEY, String(Date.now()));
                }
            } catch (e) {}
        }

        registerTab();
        window.addEventListener('pagehide', unregisterTab);
    })();
</script>
</body>
</html>
