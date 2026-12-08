<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Daftar API Key Resmi untuk Akses REST API Repositori SK (/api/v1/*)
    |--------------------------------------------------------------------------
    |
    | Mendukung lebih dari satu key yang dipisahkan dengan tanda koma (,).
    | Contoh: DECREE_API_KEYS="sk_portal_xxx,sk_siakad_yyy"
    | Gunakan `php artisan decree:generate-api-key` untuk membuat key baru.
    |
    */
    'keys' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('DECREE_API_KEYS', ''))),
        static fn (string $key): bool => $key !== ''
    )),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku Temporary Signed URL Berkas PDF & Lampiran (Menit)
    |--------------------------------------------------------------------------
    */
    'signed_url_ttl_minutes' => max(1, (int) env('DECREE_API_SIGNED_URL_TTL', 30)),

    /*
    |--------------------------------------------------------------------------
    | Batas Permintaan API per Menit (Rate Limiting)
    |--------------------------------------------------------------------------
    */
    'rate_limit_per_minute' => max(10, (int) env('DECREE_API_RATE_LIMIT', 60)),
    'file_rate_limit_per_minute' => max(20, (int) env('DECREE_API_FILE_RATE_LIMIT', 120)),
];
