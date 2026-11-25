<!DOCTYPE html>
<html lang="id" class="h-full" style="zoom: 90%;">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $maintenance['title'] ?? 'Sistem Dalam Pemeliharaan' }} - Corporate Secretariat</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- Universal 90% System Zoom -->
    <style>
        html {
            zoom: 90%;
            zoom: 0.9;
        }

        @supports not (zoom: 0.9) {
            html {
                -moz-transform: scale(0.9);
                -moz-transform-origin: top center;
                transform: scale(0.9);
                transform-origin: top center;
                width: 111.1111%;
                min-height: 111.1111%;
            }
        }

        @media (max-width: 1024px), (pointer: coarse) {
            html {
                zoom: 100% !important;
                zoom: 1 !important;
                -moz-transform: none !important;
                transform: none !important;
                width: 100% !important;
                min-height: 100% !important;
            }
        }

        @keyframes float-slow {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-8px) rotate(3deg); }
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.15); opacity: 0.3; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }

        .animate-float {
            animation: float-slow 4s ease-in-out infinite;
        }

        .pulse-glow {
            animation: pulse-ring 2.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans text-slate-900 antialiased ambient-bg flex flex-col justify-between py-8 px-4 sm:px-6 lg:px-8 min-h-screen">

    @if (isset($isPreview) && $isPreview)
        <!-- Preview Banner for Master -->
        <div class="fixed top-4 left-1/2 -translate-x-1/2 z-50 bg-amber-500 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg flex items-center space-x-2 border border-amber-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <span>Mode Pratinjau (Preview) - Hanya Anda yang melihat tampilan ini</span>
            <a href="{{ route('maintenance.settings') }}" class="underline ml-2 font-bold hover:text-amber-100">Kembali ke Pengaturan</a>
        </div>
    @endif

    <div class="flex-1 flex items-center justify-center my-auto">
        <div class="max-w-xl w-full glass-card p-6 sm:p-10 rounded-3xl shadow-2xl border border-white/80 text-center space-y-6 relative overflow-hidden">
            
            <!-- Background Decorative Blur Circle -->
            <div class="absolute -top-16 -right-16 w-44 h-44 bg-amber-200/40 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-44 h-44 bg-blue-200/40 rounded-full blur-2xl pointer-events-none"></div>

            <!-- Header Badge -->
            <div class="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-xs font-semibold shadow-xs">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                </span>
                <span>Mode Pemeliharaan Sedang Aktif</span>
            </div>

            <!-- Animated Maintenance Icon -->
            <div class="flex justify-center pt-2">
                <div class="relative flex items-center justify-center">
                    <div class="w-24 h-24 rounded-3xl bg-gradient-to-tr from-amber-500/20 via-orange-400/10 to-amber-200/40 flex items-center justify-center border border-amber-200/60 shadow-inner">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-amber-500 to-amber-600 flex items-center justify-center text-white shadow-lg shadow-amber-500/30 animate-float">
                            <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Title & Message -->
            <div class="space-y-3">
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                    {{ $maintenance['title'] ?? 'Sistem Sedang Dalam Pemeliharaan' }}
                </h1>
                <p class="text-sm text-slate-600 leading-relaxed max-w-md mx-auto">
                    {{ $maintenance['message'] ?? 'Kami sedang melakukan peningkatan performa dan pemeliharaan berkala untuk meningkatkan kenyamanan layanan. Sistem akan segera kembali normal.' }}
                </p>
            </div>

            <!-- Estimated Completion Box (If Provided) -->
            @if (!empty($maintenance['end_time']))
                <div class="p-4 bg-slate-900/5 rounded-2xl border border-slate-200/80 flex items-center justify-center space-x-3 text-slate-800">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="text-left text-xs">
                        <span class="block text-slate-500 font-medium">Estimasi Waktu Selesai:</span>
                        <span class="font-bold text-slate-900 text-sm">{{ $maintenance['end_time'] }}</span>
                    </div>
                </div>
            @endif

            <!-- Role Notification Note -->
            <div class="p-3.5 bg-blue-50/70 border border-blue-200/60 rounded-xl text-left flex items-start space-x-3 text-xs text-blue-900">
                <svg class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="space-y-0.5">
                    <p class="font-bold">Akses Khusus Direksi (Master)</p>
                    <p class="text-blue-800 text-[11px] leading-snug">
                        Selama mode pemeliharaan aktif, akses sistem hanya dibuka untuk pengguna dengan peran <strong>Direksi (Master)</strong>. Pengguna staf akan dialihkan ke halaman ini sampai pemeliharaan selesai.
                    </p>
                </div>
            </div>

            <!-- Current Session Note (If Non-Master is logged in) -->
            @auth
                @if (!auth()->user()->hasRole(\App\Support\Roles::MASTER))
                    <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-200/70 text-xs text-slate-700 flex items-center justify-between">
                        <div class="text-left">
                            <span class="text-[10px] text-slate-500 block">Anda masuk sebagai:</span>
                            <span class="font-bold text-slate-900">{{ auth()->user()->name }} ({{ auth()->user()->getRoleNames()->first() ?? 'Staff' }})</span>
                        </div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-rose-600 font-bold text-xs hover:bg-rose-50 transition-all cursor-pointer">
                                Keluar Akun
                            </button>
                        </form>
                    </div>
                @endif
            @endauth

            <!-- Action Buttons -->
            <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
                <button onclick="window.location.reload();"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-800 font-bold text-xs border border-slate-300/80 shadow-xs flex items-center justify-center space-x-2 transition-all cursor-pointer">
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Muat Ulang Halaman</span>
                </button>

                @guest
                    <a href="{{ route('login') }}"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md shadow-slate-900/10 flex items-center justify-center space-x-2 transition-all">
                        <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span>Masuk sebagai Direksi</span>
                    </a>
                @endguest

                @auth
                    @if (auth()->user()->hasRole(\App\Support\Roles::MASTER))
                        <a href="{{ route('incoming-mails.index') }}"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-md shadow-slate-900/10 flex items-center justify-center space-x-2 transition-all">
                            <span>Buka Dashboard (Master)</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    @endif
                @endauth
            </div>

        </div>
    </div>

    <!-- Footer Branding -->
    <footer class="mt-8 text-center text-xs text-slate-400 font-medium">
        &copy; {{ date('Y') }} Corporate Secretariat Repository &bull; Universitas Mercu Buana
    </footer>

</body>
</html>

