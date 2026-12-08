<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\PublicDecreeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1 — Repositori SK Publik (Read-Only)
|--------------------------------------------------------------------------
|
| Endpoint metadata wajib menggunakan header `X-API-Key` atau `Authorization: Bearer`.
| Endpoint berkas PDF & lampiran mendukung Temporary Signed URL maupun `X-API-Key`.
| Seluruh endpoint otomatis mengembalikan JSON 503 saat Mode Pemeliharaan aktif.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    // Endpoint Metadata & Pencarian (Wajib X-API-Key / Bearer)
    Route::middleware(['decree.api:key_only', 'maintenance.check', 'throttle:decree-api'])->group(function () {
        Route::get('/status', [PublicDecreeController::class, 'status'])->name('status');
        Route::get('/decrees/filters', [PublicDecreeController::class, 'filters'])->name('decrees.filters');
        Route::get('/decrees', [PublicDecreeController::class, 'index'])->name('decrees.index');
        Route::get('/decrees/{decree}', [PublicDecreeController::class, 'show'])
            ->whereUuid('decree')
            ->name('decrees.show');
    });

    // Endpoint Streaming / Unduh Berkas (Mendukung Temporary Signed URL maupun X-API-Key)
    Route::middleware(['decree.api:key_or_signed', 'maintenance.check', 'throttle:decree-api-files'])->group(function () {
        Route::get('/decrees/{decree}/file', [PublicDecreeController::class, 'streamMainFile'])
            ->whereUuid('decree')
            ->name('decrees.file');

        Route::get('/decrees/{decree}/attachments/{attachment}/file', [PublicDecreeController::class, 'streamAttachment'])
            ->whereUuid(['decree', 'attachment'])
            ->name('decrees.attachments.file');
    });
});
