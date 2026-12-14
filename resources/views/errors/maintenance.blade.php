<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $maintenance['title'] ?? 'Sistem Dalam Pemeliharaan' }} - Corporate Secretariat</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- CSS Khusus & Mandiri Hanya Untuk Halaman Maintenance (Tidak Bergantung Pada public/build) -->
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            color: #0f172a;
        }

        body.maintenance-page {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            padding: 24px 16px;
            background:
                radial-gradient(circle at 12% 18%, rgba(253, 224, 71, 0.38), transparent 36%),
                radial-gradient(circle at 88% 16%, rgba(244, 114, 182, 0.30), transparent 38%),
                radial-gradient(circle at 82% 85%, rgba(56, 189, 248, 0.32), transparent 40%),
                radial-gradient(circle at 15% 84%, rgba(52, 211, 153, 0.28), transparent 38%),
                linear-gradient(135deg, #fffbeb 0%, #fdf2f8 48%, #eff6ff 100%);
        }

        .preview-banner {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 16px;
            padding: 8px 18px;
            border-radius: 9999px;
            background: linear-gradient(90deg, #f59e0b, #ec4899, #6366f1);
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            border: 1.5px solid rgba(255, 255, 255, 0.75);
            box-shadow: 0 10px 24px -6px rgba(236, 72, 153, 0.35);
            text-align: center;
        }

        .preview-banner a {
            color: #ffffff;
            font-weight: 700;
            text-decoration: underline;
        }

        .maintenance-main {
            flex: 1;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px 0;
        }

        .maintenance-card {
            position: relative;
            width: 100%;
            max-width: 440px;
            padding: 28px 26px;
            border-radius: 26px;
            background: rgba(255, 255, 255, 0.93);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 2px solid #ffffff;
            box-shadow: 0 22px 46px -12px rgba(15, 23, 42, 0.14);
            text-align: center;
            overflow: hidden;
        }

        .blob {
            position: absolute;
            width: 136px;
            height: 136px;
            border-radius: 9999px;
            filter: blur(34px);
            pointer-events: none;
            z-index: 0;
        }

        .blob-top {
            top: -48px;
            right: -48px;
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.45), rgba(244, 114, 182, 0.45));
        }

        .blob-bottom {
            bottom: -48px;
            left: -48px;
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.45), rgba(52, 211, 153, 0.45));
        }

        .card-inner {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 15px;
            border-radius: 9999px;
            background: linear-gradient(90deg, #f59e0b, #f97316, #f43f5e);
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 8px 18px -6px rgba(249, 115, 22, 0.45);
        }

        .status-dot-wrap {
            position: relative;
            display: inline-flex;
            width: 8px;
            height: 8px;
        }

        .status-dot-ping {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background: #ffffff;
            opacity: 0.8;
            animation: ping 1.4s cubic-bezier(0, 0, 0.2, 1) infinite;
        }

        .status-dot {
            position: relative;
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #ffffff;
        }

        @keyframes ping {
            75%, 100% {
                transform: scale(2);
                opacity: 0;
            }
        }

        @keyframes cat-float {
            0%, 100% { transform: translateY(0px) rotate(-1deg); }
            50% { transform: translateY(-5px) rotate(1.2deg); }
        }

        .cat-ring {
            padding: 4px;
            border-radius: 22px;
            background: linear-gradient(135deg, #fbbf24, #ec4899, #38bdf8);
            box-shadow: 0 12px 24px -8px rgba(236, 72, 153, 0.32);
            animation: cat-float 3.8s ease-in-out infinite;
        }

        .cat-frame {
            width: 132px;
            height: 132px;
            border-radius: 18px;
            background-color: #eeeeee;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cat-frame img {
            width: 132px;
            height: 132px;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .title {
            margin: 0;
            font-size: 23px;
            line-height: 1.25;
            font-weight: 800;
            letter-spacing: -0.02em;
            background: linear-gradient(90deg, #d97706, #e11d48, #4f46e5);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .message {
            margin: 0;
            max-width: 360px;
            font-size: 13.5px;
            line-height: 1.6;
            color: #475569;
        }

        .eta-pill {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 9px 16px;
            border-radius: 14px;
            background: linear-gradient(90deg, #f0f9ff, #eef2ff, #f5f3ff);
            border: 1px solid #bae6fd;
            font-size: 12px;
            color: #334155;
        }

        .eta-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: linear-gradient(90deg, #0ea5e9, #6366f1);
            flex-shrink: 0;
        }

        .eta-value {
            font-weight: 700;
            font-size: 13px;
            color: #4338ca;
        }

        .session-box {
            width: 100%;
            padding: 11px 14px;
            border-radius: 14px;
            background: linear-gradient(90deg, #fffbeb, #fff1f2);
            border: 1px solid #fde68a;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            text-align: left;
            font-size: 12px;
        }

        .session-label {
            display: block;
            font-size: 10px;
            color: #64748b;
        }

        .session-user {
            font-weight: 700;
            color: #0f172a;
        }

        .btn-logout {
            padding: 7px 12px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid #fecdd3;
            color: #e11d48;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-logout:hover {
            background: #e11d48;
            color: #ffffff;
        }

        .actions {
            width: 100%;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding-top: 4px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 12px;
            border: none;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }

        .btn:hover {
            opacity: 0.94;
            transform: translateY(-1px);
        }

        .btn-refresh {
            background: linear-gradient(90deg, #0ea5e9, #10b981);
            box-shadow: 0 8px 18px -6px rgba(14, 165, 233, 0.45);
        }

        .btn-primary {
            background: linear-gradient(90deg, #7c3aed, #d946ef);
            box-shadow: 0 8px 18px -6px rgba(124, 58, 237, 0.45);
        }

        .maintenance-footer {
            margin-top: 16px;
            text-align: center;
            font-size: 12px;
            font-weight: 500;
            color: #64748b;
        }

        @media (max-width: 480px) {
            .maintenance-card {
                padding: 24px 18px;
            }
            .cat-frame,
            .cat-frame img {
                width: 116px;
                height: 116px;
            }
            .title {
                font-size: 20px;
            }
            .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body class="maintenance-page">

    @if (isset($isPreview) && $isPreview)
        <div class="preview-banner">
            <span>Mode Pratinjau (Preview)</span>
            <a href="{{ route('maintenance.settings') }}">Kembali ke Pengaturan</a>
        </div>
    @endif

    <main class="maintenance-main">
        <div class="maintenance-card">
            <div class="blob blob-top"></div>
            <div class="blob blob-bottom"></div>

            <div class="card-inner">
                <!-- Badge Status -->
                <div class="status-badge">
                    <span class="status-dot-wrap">
                        <span class="status-dot-ping"></span>
                        <span class="status-dot"></span>
                    </span>
                    <span>Mode Pemeliharaan Sedang Aktif</span>
                </div>

                <!-- Foto Kucing Teknisi -->
                <div class="cat-ring">
                    <div class="cat-frame">
                        <img src="{{ asset('images/maintenance-cat.jpg') }}"
                            width="132"
                            height="132"
                            alt="Kucing teknisi sedang memperbaiki sistem">
                    </div>
                </div>

                <!-- Judul & Pesan -->
                <h1 class="title">
                    {{ $maintenance['title'] ?? 'Sistem Sedang Dalam Pemeliharaan' }}
                </h1>

                <p class="message">
                    {{ $maintenance['message'] ?? 'Lagi dirapikan dulu sebentar ya! Tim kami sedang melakukan pemeliharaan sistem agar lebih cepat dan nyaman digunakan.' }}
                </p>

                <!-- Estimasi Waktu Selesai -->
                @if (!empty($maintenance['end_time']))
                    <div class="eta-pill">
                        <span class="eta-dot"></span>
                        <span>
                            Estimasi Selesai:
                            <span class="eta-value">{{ $maintenance['end_time'] }}</span>
                        </span>
                    </div>
                @endif

                <!-- Info Sesi Pengguna Non-Master -->
                @auth
                    @if (!auth()->user()->hasRole(\App\Support\Roles::MASTER))
                        <div class="session-box">
                            <div>
                                <span class="session-label">Masuk sebagai:</span>
                                <span class="session-user">{{ auth()->user()->name }} ({{ auth()->user()->getRoleNames()->first() ?? 'Staff' }})</span>
                            </div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn-logout">Keluar Akun</button>
                            </form>
                        </div>
                    @endif
                @endauth

                <!-- Tombol Aksi -->
                <div class="actions">
                    <button type="button" onclick="window.location.reload();" class="btn btn-refresh">
                        Muat Ulang Halaman
                    </button>

                    @guest
                        <a href="{{ route('login') }}" class="btn btn-primary">
                            Masuk sebagai Direksi
                        </a>
                    @endguest

                    @auth
                        @if (auth()->user()->hasRole(\App\Support\Roles::MASTER))
                            <a href="{{ route('incoming-mails.index') }}" class="btn btn-primary">
                                Buka Dashboard (Master) &rarr;
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </main>

    <footer class="maintenance-footer">
        &copy; {{ date('Y') }} Corporate Secretariat Repository &bull; Universitas Mercu Buana
    </footer>

</body>
</html>
