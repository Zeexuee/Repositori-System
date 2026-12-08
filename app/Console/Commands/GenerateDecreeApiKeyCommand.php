<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateDecreeApiKeyCommand extends Command
{
    protected $signature = 'decree:generate-api-key
                            {--prefix=sk_repo : Awalan API Key untuk identifikasi aplikasi pemanggil}
                            {--write : Tambahkan key baru langsung ke dalam file .env}';

    protected $description = 'Buat API Key baru untuk akses REST API Repositori SK (/api/v1/*)';

    public function handle(): int
    {
        $rawPrefix = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $this->option('prefix')) ?: 'sk_repo';
        $generatedKey = strtolower($rawPrefix).'_'.Str::random(48);

        if ($this->option('write')) {
            $envPath = base_path('.env');
            if (! file_exists($envPath)) {
                $this->error('File .env tidak ditemukan.');

                return self::FAILURE;
            }

            $contents = (string) file_get_contents($envPath);

            if (preg_match('/^DECREE_API_KEYS=(.*)$/m', $contents, $matches)) {
                $existingRaw = trim($matches[1], " \t\n\r\0\x0B\"'");
                $newValue = $existingRaw !== ''
                    ? $existingRaw.','.$generatedKey
                    : $generatedKey;

                $updated = (string) preg_replace(
                    '/^DECREE_API_KEYS=.*$/m',
                    'DECREE_API_KEYS="'.$newValue.'"',
                    $contents,
                    1
                );
            } else {
                $updated = rtrim($contents, "\r\n").PHP_EOL.PHP_EOL.'DECREE_API_KEYS="'.$generatedKey.'"'.PHP_EOL;
            }

            file_put_contents($envPath, $updated);
            $this->info('API Key baru berhasil ditambahkan ke DECREE_API_KEYS pada file .env.');
        }

        $this->line('');
        $this->info('Decree Public API Key:');
        $this->line($generatedKey);
        $this->line('');
        $this->comment('Simpan key ini pada .env proyek luar (header `X-API-Key` atau `Authorization: Bearer`).');

        return self::SUCCESS;
    }
}
