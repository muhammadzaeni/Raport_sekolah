<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Raport SMAS MANBAUL HUDA</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes fadeSlideUp {
            0% {
                opacity: 0;
                transform: translateY(18px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeSlideLeft {
            0% {
                opacity: 0;
                transform: translateX(22px);
            }
            100% {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes marqueeRun {
            0% {
                transform: translateX(0%);
            }
            100% {
                transform: translateX(-50%);
            }
        }

        .anim-up-1 { animation: fadeSlideUp 0.65s ease-out both; }
        .anim-up-2 { animation: fadeSlideUp 0.75s ease-out 0.12s both; }
        .anim-up-3 { animation: fadeSlideUp 0.8s ease-out 0.24s both; }
        .anim-up-4 { animation: fadeSlideUp 0.85s ease-out 0.36s both; }
        .anim-card { animation: fadeSlideLeft 0.75s ease-out 0.15s both; }

        .marquee-track {
            display: flex;
            width: max-content;
            animation: marqueeRun 24s linear infinite;
        }
        .marquee-wrap:hover .marquee-track {
            animation-play-state: paused;
        }

        button {
            transition: transform 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        box-shadow 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        background-color 0.18s ease;
        }
        button:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 22px -6px rgba(15, 23, 42, 0.4);
        }
        button:active {
            transform: translateY(0) scale(0.96);
        }
    </style>
</head>
<body class="min-h-screen relative bg-slate-900 text-white antialiased overflow-x-hidden flex flex-col justify-between"
      style="background-image: url('{{ asset('images/halaman-sekolah.jpeg') }}'); background-size: cover; background-position: center; background-attachment: fixed;">

    <!-- Overlay agar kontras tetap tajam dan nyaman dibaca -->
    <div class="fixed inset-0 bg-gradient-to-br from-slate-950/75 via-slate-900/50 to-slate-950/80 pointer-events-none"></div>

    {{-- <!-- Running Text / Ticker Bar Modern di Atas -->
    <div class="relative z-10 w-full bg-slate-950/55 backdrop-blur-md border-b border-white/15 py-2 overflow-hidden marquee-wrap">
        <div class="marquee-track text-xs text-sky-200 font-medium tracking-wide">
            <span class="px-8">
                Selamat Datang di Portal Raport SMAS MANBAUL HUDA &bull; Kurikulum Merdeka Terintegrasi Dapodik &bull; Jl. Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841 &bull; Email: smamanbaulhuda17@gmail.com
            </span>
            <span class="px-8" aria-hidden="true">
                Selamat Datang di Portal Raport SMAS MANBAUL HUDA &bull; Kurikulum Merdeka Terintegrasi Dapodik &bull; Jl. Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841 &bull; Email: smamanbaulhuda17@gmail.com
            </span>
        </div>
    </div> --}}

    <!-- Konten Utama 2 Kolom -->
    <main class="relative z-10 flex-1 flex items-center py-8 px-4 sm:px-8 lg:px-14">
        <div class="w-full max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">

            <!-- Kolom Kiri: Identitas & Hero -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Logo + Header Sekolah -->
                <div class="flex items-center gap-3.5 anim-up-1">
                    @if(file_exists(public_path('images/logo-sekolah.jpg')))
                        <img src="{{ asset('images/logo-sekolah.jpg') }}" alt="Logo SMAS Manbaul Huda"
                             class="w-14 h-14 rounded-xl object-cover bg-white/95 p-0.5 shadow-lg ring-2 ring-white/30 shrink-0">
                    @else
                        <div class="w-14 h-14 rounded-xl bg-sky-500 flex items-center justify-center font-bold text-lg text-white shadow-lg ring-2 ring-white/30 shrink-0">
                            MH
                        </div>
                    @endif
                    <div>
                        <div class="text-[11px] uppercase tracking-widest text-sky-200 font-semibold">
                            Kurikulum Merdeka &bull; Terintegrasi Dapodik
                        </div>
                        <div class="text-base sm:text-lg font-bold text-white leading-tight">
                            Raport SMAS MANBAUL HUDA
                        </div>
                        <div class="text-xs text-slate-200">
                            {{ $sekolah?->nama ?? 'SMAS Manbaul Huda' }}
                        </div>
                    </div>
                </div>

                <!-- Judul Besar dengan Animasi Fade Slide Up -->
                <div class="space-y-3 anim-up-2">
                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight drop-shadow-md">
                        Raport SMAS<br>
                        <span class="text-sky-300">MANBAUL HUDA</span>
                    </h1>
                    <p class="text-sm sm:text-base text-slate-100/90 max-w-lg leading-relaxed drop-shadow">
                        Sistem Informasi Raport Digital<br>
                        Kurikulum Merdeka &bull; Terintegrasi Dapodik
                    </p>
                </div>

                <!-- Badge Pills -->
                @php($activeTa = $activeTahunAjaran ?? \App\Models\TahunAjaran::active())
                @php($tahunAjaranText = 'Tahun Ajaran ' . ($activeTa?->tahun_ajaran ?? '-') . ' (' . ($activeTa?->semester ?? '-') . ')')
                <div class="flex flex-wrap gap-2.5 text-xs anim-up-3">
                    <span class="px-3.5 py-1.5 rounded-full bg-slate-950/60 backdrop-blur-md border border-white/20 text-slate-100 font-medium shadow-sm">
                        <strong class="text-white">{{ $tahunAjaranText }}</strong>
                    </span>
                    <span class="px-3.5 py-1.5 rounded-full bg-slate-950/60 backdrop-blur-md border border-white/20 text-slate-100 font-medium shadow-sm">
                        {{ $sekolah?->nama ?? 'SMAS MANBAUL HUDA' }}
                    </span>
                    <span class="px-3.5 py-1.5 rounded-full bg-slate-950/60 backdrop-blur-md border border-white/20 text-sky-200 font-medium shadow-sm">
                        Terintegrasi Dapodik
                    </span>
                </div>
            </div>

            <!-- Kolom Kanan: Card Login Glassmorphism -->
            <div class="lg:col-span-5 flex justify-center lg:justify-end anim-card">
                <div class="w-full max-w-md bg-slate-900/45 backdrop-blur-xl border border-white/25 rounded-2xl shadow-2xl p-6 sm:p-8 space-y-5">
                    <div>
                        <h2 class="text-2xl font-bold text-white"> Selamat Datang Di Aplikasi Raport SMADA </h2>
                        <p class="text-xs sm:text-sm text-slate-200/90 mt-1">
                            Silakan masuk ke akun Raport SMAS MANBAUL HUDA
                        </p>
                    </div>

                    <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                        @csrf

                        @if($errors->any())
                            <div class="bg-rose-500/25 border border-rose-300/50 text-rose-100 text-xs sm:text-sm px-3.5 py-2.5 rounded-xl backdrop-blur-sm">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-medium text-slate-100 mb-1.5">Username / NUPTK / NISN / Email</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-white/75 pointer-events-none">
                                    <x-icon name="user" class="w-4 h-4" />
                                </span>
                                <input type="text"
                                       name="username"
                                       value="{{ old('username') }}"
                                       required
                                       autofocus
                                       placeholder="Masukkan username Anda"
                                       class="w-full rounded-xl bg-white/20 border border-white/30 pl-9 pr-3.5 py-2.5 text-sm text-white placeholder-white/60 focus:bg-white/25 focus:ring-2 focus:ring-sky-400 focus:border-sky-400 outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-100 mb-1.5">Password</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-white/75 pointer-events-none">
                                    <x-icon name="lock" class="w-4 h-4" />
                                </span>
                                <input type="password"
                                       id="password-input"
                                       name="password"
                                       required
                                       placeholder="••••••••"
                                       class="w-full rounded-xl bg-white/20 border border-white/30 pl-9 pr-10 py-2.5 text-sm text-white placeholder-white/60 focus:bg-white/25 focus:ring-2 focus:ring-sky-400 focus:border-sky-400 outline-none transition">
                                <button type="button"
                                        onclick="togglePasswordVisibility()"
                                        aria-label="Tampilkan atau sembunyikan password"
                                        class="absolute inset-y-0 right-0 px-3 flex items-center text-white/75 hover:text-white transition">
                                    <svg id="eye-open-icon" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs text-slate-200/90">
                            <span>Semester: <strong class="text-white">{{ $setting->semester_id }}</strong></span>
                            <span class="text-[11px] text-slate-300">{{ $tahunAjaranText }}</span>
                        </div>

                        <button type="submit"
                                class="w-full bg-blue-600 hover:bg-blue-500 text-white font-semibold py-2.5 px-4 rounded-xl text-sm shadow-lg shadow-blue-600/30 flex items-center justify-center gap-2">
                            <x-icon name="login" class="w-4 h-4" />
                            <span>Masuk Aplikasi</span>
                        </button>
                         <div class="bg-white/10 border border-white/20 rounded-xl p-3 text-xs text-slate-100/90 space-y-1">
                            <div class="font-semibold text-white">Lupa Password/belum Aktivasi?:</div>
                            <div>Hubungi Operator / Admin Sekolah </div>

                        </div>
                        
                    </form>
                </div>
            </div>

        </div>
    </main>

    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById('password-input');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
