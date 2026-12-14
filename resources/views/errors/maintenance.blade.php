<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $maintenance['title'] ?? 'Sistem Dalam Pemeliharaan' }} - Corporate Secretariat</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- CSS Mandiri Minimalis Monochrome Slate Khusus Halaman Maintenance -->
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
            background-color: #f1f5f9;
        }

        .preview-banner {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
            padding: 7px 16px;
            border-radius: 9999px;
            background-color: #0f172a;
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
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
            width: 100%;
            max-width: 420px;
            padding: 32px 26px;
            border-radius: 22px;
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 14px 32px -12px rgba(15, 23, 42, 0.08);
            text-align: center;
        }

        .card-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 16px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 9999px;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            color: #0f172a;
            font-size: 11.5px;
            font-weight: 700;
            letter-spacing: 0.01em;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 9999px;
            background-color: #0f172a;
            flex-shrink: 0;
        }

        .cat-frame {
            width: 132px;
            height: 132px;
            border-radius: 18px;
            background-color: #eeeeee;
            border: 1px solid #e2e8f0;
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
            font-size: 22px;
            line-height: 1.25;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0f172a;
        }

        .message {
            margin: 0;
            max-width: 340px;
            font-size: 13.5px;
            line-height: 1.6;
            color: #475569;
        }

        .eta-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 12px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 12px;
            color: #475569;
        }

        .eta-value {
            font-weight: 700;
            font-size: 13px;
            color: #0f172a;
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
                padding: 26px 20px;
            }
            .cat-frame,
            .cat-frame img {
                width: 116px;
                height: 116px;
            }
            .title {
                font-size: 20px;
            }
        }
    </style>
</head>

<body class="maintenance-page">

    @if (isset($isPreview) && $isPreview)
        <div class="preview-banner">
            Mode Pratinjau (Preview)
        </div>
    @endif

    <main class="maintenance-main">
        <div class="maintenance-card">
            <div class="card-inner">
                <!-- Badge Status -->
                <div class="status-badge">
                    <span class="status-dot"></span>
                    <span>Mode Pemeliharaan Sedang Aktif</span>
                </div>

                <!-- Foto Kucing Teknisi -->
                <div class="cat-frame">
                    <img src="{{ asset('images/maintenance-cat.jpg') }}"
                        width="132"
                        height="132"
                        alt="Kucing teknisi sedang memperbaiki sistem">
                </div>

                <!-- Judul & Pesan -->
                <h1 class="title">
                    {{ $maintenance['title'] ?? 'Sistem Sedang Dalam Pemeliharaan' }}
                </h1>

                <p class="message">
                    {{ $maintenance['message'] ?? 'Kami sedang melakukan pemeliharaan sistem untuk sementara waktu. Silakan coba kembali beberapa saat lagi.' }}
                </p>

                <!-- Estimasi Waktu Selesai -->
                @if (!empty($maintenance['end_time']))
                    <div class="eta-pill">
                        <span>Estimasi Selesai:</span>
                        <span class="eta-value">{{ $maintenance['end_time'] }}</span>
                    </div>
                @endif
            </div>
        </div>
    </main>

    <footer class="maintenance-footer">
        &copy; {{ date('Y') }} Corporate Secretariat Repository &bull; Universitas Mercu Buana
    </footer>

</body>
</html>
