<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memverifikasi akses ke REST API Repositori SK (/api/v1/*).
 *
 * Mode:
 * - "key_only" (default): Wajib menyertakan API Key valid pada header `X-API-Key` atau `Authorization: Bearer <key>`.
 * - "key_or_signed": Mengizinkan akses menggunakan API Key valid ATAU Temporary Signed URL Laravel yang belum kedaluwarsa.
 */
class VerifyDecreeApiAccess
{
    public function handle(Request $request, Closure $next, string $mode = 'key_only'): Response
    {
        if ($mode === 'key_or_signed' && $request->hasValidSignature()) {
            return $next($request);
        }

        $configuredKeys = array_values(array_filter(
            (array) config('decree_api.keys', []),
            static fn ($key): bool => is_string($key) && trim($key) !== ''
        ));

        $providedKey = $this->extractProvidedKey($request);

        if ($configuredKeys === []) {
            return response()->json([
                'success' => false,
                'error' => 'api_not_configured',
                'message' => 'Layanan API Repositori SK belum dikonfigurasi pada server utama.',
            ], 503);
        }

        if ($providedKey === '' || ! $this->matchesAnyConfiguredKey($providedKey, $configuredKeys)) {
            $message = $mode === 'key_or_signed'
                ? 'Akses berkas ditolak. Tautan sudah kedaluwarsa atau API Key tidak valid.'
                : 'Akses API ditolak. Sertakan X-API-Key atau Bearer Token yang valid.';

            return response()->json([
                'success' => false,
                'error' => 'unauthorized',
                'message' => $message,
            ], 401);
        }

        return $next($request);
    }

    private function extractProvidedKey(Request $request): string
    {
        $headerKey = trim((string) $request->header('X-API-Key', ''));
        if ($headerKey !== '') {
            return $headerKey;
        }

        $bearer = trim((string) $request->bearerToken());

        return $bearer;
    }

    /**
     * Evaluasi seluruh key secara constant-time untuk mencegah timing side-channel.
     *
     * @param  array<int, string>  $configuredKeys
     */
    private function matchesAnyConfiguredKey(string $providedKey, array $configuredKeys): bool
    {
        $matched = false;

        foreach ($configuredKeys as $validKey) {
            if (hash_equals($validKey, $providedKey)) {
                $matched = true;
            }
        }

        return $matched;
    }
}
