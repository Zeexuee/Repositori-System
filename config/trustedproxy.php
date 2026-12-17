<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Diisi "*" saat aplikasi berjalan di belakang reverse proxy seperti Caddy
    | atau Nginx agar skema HTTPS, domain asli, dan IP pengguna tetap akurat.
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
