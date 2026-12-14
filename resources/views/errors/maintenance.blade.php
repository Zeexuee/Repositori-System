<!DOCTYPE html>
<html lang="id" class="h-full" style="zoom: 90%;">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $maintenance['title'] ?? 'Sistem Dalam Pemeliharaan' }} - Corporate Secretariat</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- Universal 90% System Zoom & Khusus Style Halaman Maintenance -->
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

        @keyframes cat-float {
            0%, 100% { transform: translateY(0px) rotate(-1deg); }
            50% { transform: translateY(-7px) rotate(1.5deg); }
        }

        .animate-cat-float {
            animation: cat-float 3.8s ease-in-out infinite;
        }

        .maintenance-bg {
            background:
                radial-gradient(circle at 12% 18%, rgba(253, 224, 71, 0.35), transparent 36%),
                radial-gradient(circle at 88% 16%, rgba(244, 114, 182, 0.28), transparent 38%),
                radial-gradient(circle at 82% 85%, rgba(56, 189, 248, 0.30), transparent 40%),
                radial-gradient(circle at 15% 84%, rgba(52, 211, 153, 0.25), transparent 38%),
                linear-gradient(135deg, #fffbeb 0%, #fdf2f8 45%, #eff6ff 100%);
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans text-slate-900 antialiased maintenance-bg flex flex-col justify-between py-8 px-4 sm:px-6 lg:px-8 min-h-screen">

    @if (isset($isPreview) && $isPreview)
        <!-- Preview Banner for Master -->
        <div class="fixed top-4 left-1/2 -translate-x-1/2 z-50 bg-gradient-to-r from-amber-500 via-pink-500 to-indigo-500 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg flex items-center space-x-2 border border-white/60">
            <span>Mode Pratinjau (Preview)</span>
            <a href="{{ route('maintenance.settings') }}" class="underline ml-2 font-bold hover:text-amber-100">Kembali ke Pengaturan</a>
        </div>
    @endif

    <div class="flex-1 flex items-center justify-center my-auto">
        <div class="max-w-lg w-full bg-white/90 backdrop-blur-xl p-6 sm:p-9 rounded-3xl shadow-2xl border-2 border-white text-center space-y-5 relative overflow-hidden">

            <!-- Dekorasi Warna Lembut di Sudut Card -->
            <div class="absolute -top-14 -right-14 w-36 h-36 bg-gradient-to-br from-amber-300/40 to-pink-300/40 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute -bottom-14 -left-14 w-36 h-36 bg-gradient-to-tr from-sky-300/40 to-emerald-300/40 rounded-full blur-2xl pointer-events-none"></div>

            <!-- Badge Status -->
            <div class="relative inline-flex items-center space-x-2 px-4 py-1.5 rounded-full bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 text-white text-xs font-bold shadow-md shadow-orange-500/20">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-80"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
                </span>
                <span>Mode Pemeliharaan Sedang Aktif</span>
            </div>

            <!-- Foto Kucing Teknisi (Colorful & Simple) -->
            <div class="relative flex justify-center pt-1">
                <div class="p-1.5 rounded-3xl bg-gradient-to-tr from-amber-400 via-pink-500 to-sky-400 shadow-xl animate-cat-float">
                    <div class="w-40 h-40 sm:w-48 sm:h-48 rounded-[1.25rem] bg-[#ededed] overflow-hidden flex items-center justify-center">
                        <img src="{{ asset('images/maintenance-cat.jpg') }}"
                            alt="Kucing teknisi sedang memperbaiki sistem"
                            class="w-full h-full object-contain">
                    </div>
                </div>
            </div>

            <!-- Judul & Pesan Singkat -->
            <div class="relative space-y-2.5">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-amber-600 via-rose-600 to-indigo-600 tracking-tight">
                    {{ $maintenance['title'] ?? 'Sistem Sedang Dalam Pemeliharaan' }}
                </h1>
                <p class="text-sm text-slate-600 leading-relaxed max-w-md mx-auto">
                    {{ $maintenance['message'] ?? 'Lagi dirapikan dulu sebentar ya! Tim kami sedang melakukan pemeliharaan sistem agar lebih cepat dan nyaman digunakan.' }}
                </p>
            </div>

            <!-- Estimasi Waktu Selesai -->
            @if (!empty($maintenance['end_time']))
                <div class="relative inline-flex items-center gap-3 px-5 py-3 rounded-2xl bg-gradient-to-r from-sky-50 via-indigo-50 to-violet-50 border border-sky-200/80 text-slate-800 shadow-2xs">
                    <span class="w-2.5 h-2.5 rounded-full bg-gradient-to-r from-sky-500 to-indigo-500 flex-shrink-0"></span>
                    <div class="text-left text-xs">
                        <span class="text-slate-500 font-medium">Estimasi Selesai: </span>
                        <span class="font-bold text-indigo-700 text-sm">{{ $maintenance['end_time'] }}</span>
                    </div>
                </div>
            @endif

            <!-- Info Sesi Pengguna Non-Master -->
            @auth
                @if (!auth()->user()->hasRole(\App\Support\Roles::MASTER))
                    <div class="relative p-3 bg-gradient-to-r from-amber-50 to-rose-50 rounded-2xl border border-amber-200/80 text-xs text-slate-700 flex items-center justify-between gap-3">
                        <div class="text-left truncate">
                            <span class="text-[10px] text-slate-500 block">Masuk sebagai:</span>
                            <span class="font-bold text-slate-900">{{ auth()->user()->name }} ({{ auth()->user()->getRoleNames()->first() ?? 'Staff' }})</span>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="flex-shrink-0">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-white border border-rose-200 text-rose-600 font-bold text-xs hover:bg-rose-500 hover:text-white transition-all cursor-pointer">
                                Keluar Akun
                            </button>
                        </form>
                    </div>
                @endif
            @endauth

            <!-- Tombol Aksi -->
            <div class="relative pt-1 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                <button onclick="window.location.reload();"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-gradient-to-r from-sky-500 to-emerald-500 hover:from-sky-600 hover:to-emerald-600 text-white font-bold text-xs shadow-md shadow-sky-500/20 transition-all cursor-pointer">
                    Muat Ulang Halaman
                </button>

                @guest
                    <a href="{{ route('login') }}"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 text-white font-bold text-xs shadow-md shadow-violet-500/20 transition-all">
                        Masuk sebagai Direksi
                    </a>
                @endguest

                @auth
                    @if (auth()->user()->hasRole(\App\Support\Roles::MASTER))
                        <a href="{{ route('incoming-mails.index') }}"
                            class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-gradient-to-r from-violet-600 to-fuchsia-600 hover:from-violet-700 hover:to-fuchsia-700 text-white font-bold text-xs shadow-md shadow-violet-500/20 transition-all">
                            Buka Dashboard (Master) &rarr;
                        </a>
                    @endif
                @endauth
            </div>

        </div>
    </div>

    <!-- Footer Branding -->
    <footer class="mt-6 text-center text-xs text-slate-500 font-medium">
        &copy; {{ date('Y') }} Corporate Secretariat Repository &bull; Universitas Mercu Buana
    </footer>

</body>
</html>
