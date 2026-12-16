<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\BroadcastEmail;
use App\Models\Decree;
use App\Models\DecreeAttachment;
use App\Models\DecreeHistory;
use App\Models\IncomingMail;
use App\Models\IncomingMailAttachment;
use App\Models\IncomingMailDispositionRecipient;
use App\Models\IncomingMailReturnRecipient;
use App\Models\OutgoingMail;
use App\Models\OutgoingMailAttachment;
use App\Models\OutgoingMailFileHistory;
use App\Models\OutgoingMailReturnRecipient;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MigrateDocumentsToS3 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:migrate-s3
        {--disk=s3 : Disk tujuan S3/RustFS yang dikonfigurasi di config/filesystems.php}
        {--dry-run : Simulasikan migrasi tanpa mengunggah atau menghapus berkas}
        {--delete-local : Hapus berkas lokal setelah terverifikasi berhasil diunggah ke S3}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Salin seluruh berkas surat, SK kampus, tanda tangan, dan lampiran broadcast dari penyimpanan lokal ke S3/RustFS.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $targetDisk = (string) $this->option('disk');
        $dryRun = (bool) $this->option('dry-run');
        $deleteLocal = (bool) $this->option('delete-local');

        if (! array_key_exists($targetDisk, config('filesystems.disks', []))) {
            $this->components->error("Disk [{$targetDisk}] tidak ditemukan di config/filesystems.php.");

            return self::FAILURE;
        }

        if (! $dryRun) {
            try {
                Storage::disk($targetDisk)->exists('__connection_probe__');
            } catch (Throwable $exception) {
                $detail = $exception->getPrevious()?->getMessage();
                $message = $detail ? "{$exception->getMessage()} ({$detail})" : $exception->getMessage();
                $this->components->error("Gagal terhubung ke disk [{$targetDisk}]: {$message}");

                return self::FAILURE;
            }
        }

        $entries = $this->collectEntries();

        if ($entries === []) {
            $this->components->info('Tidak ada berkas yang perlu dimigrasi.');

            return self::SUCCESS;
        }

        $this->components->info('Menemukan '.count($entries).' referensi berkas di database.');
        if ($dryRun) {
            $this->components->warn('Mode DRY-RUN aktif: tidak ada berkas yang diunggah atau dihapus.');
        }

        $uploaded = 0;
        $skipped = 0;
        $missing = 0;
        $failed = 0;
        $deletedLocal = 0;

        foreach ($entries as $entry) {
            $path = $entry['path'];
            $sourceDisk = $this->findSourceDisk($path, $entry['sources']);

            if ($sourceDisk === null) {
                if (! $dryRun && Storage::disk($targetDisk)->exists($path)) {
                    $skipped++;

                    continue;
                }
                $missing++;
                $this->line(" <fg=yellow>[MISSING]</> {$path} (tidak ada di penyimpanan lokal)");

                continue;
            }

            if ($dryRun) {
                $this->line(" <fg=cyan>[DRY-RUN]</> {$sourceDisk}:{$path} -> {$targetDisk}:{$path}");
                $uploaded++;

                continue;
            }

            try {
                if (Storage::disk($targetDisk)->exists($path)) {
                    $skipped++;
                } else {
                    $stream = Storage::disk($sourceDisk)->readStream($path);
                    if ($stream === false || $stream === null) {
                        $failed++;
                        $this->line(" <fg=red>[ERROR]</> Gagal membaca stream {$sourceDisk}:{$path}");

                        continue;
                    }

                    try {
                        $ok = Storage::disk($targetDisk)->writeStream($path, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }

                    if (! $ok || ! Storage::disk($targetDisk)->exists($path)) {
                        $failed++;
                        $this->line(" <fg=red>[ERROR]</> Gagal verifikasi upload {$targetDisk}:{$path}");

                        continue;
                    }

                    $uploaded++;
                }

                if ($deleteLocal && Storage::disk($sourceDisk)->exists($path)) {
                    Storage::disk($sourceDisk)->delete($path);
                    $deletedLocal++;
                }
            } catch (Throwable $exception) {
                $failed++;
                $this->line(" <fg=red>[ERROR]</> {$path}: {$exception->getMessage()}");
            }
        }

        $this->newLine();
        $this->components->info('Ringkasan Migrasi ke '.strtoupper($targetDisk).':');
        $this->line(" • Berhasil diunggah : {$uploaded}");
        $this->line(" • Sudah ada (skip)  : {$skipped}");
        $this->line(" • Hilang di lokal   : {$missing}");
        $this->line(" • Gagal             : {$failed}");
        if ($deleteLocal) {
            $this->line(" • Lokal dihapus     : {$deletedLocal}");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Collect unique file paths and their possible local source disks from database records.
     *
     * @return array<int, array{path: string, sources: array<int, string>}>
     */
    private function collectEntries(): array
    {
        $map = [];

        $register = static function (?string $path, array $sources) use (&$map): void {
            if (! is_string($path) || trim($path) === '') {
                return;
            }
            $normalized = trim($path);
            if (! isset($map[$normalized])) {
                $map[$normalized] = $sources;
            } else {
                $map[$normalized] = array_values(array_unique(array_merge($map[$normalized], $sources)));
            }
        };

        $collectLocal = static function (Builder $query, array $columns) use ($register): void {
            $query->select($columns)->chunk(200, static function ($rows) use ($columns, $register): void {
                foreach ($rows as $row) {
                    foreach ($columns as $column) {
                        $register($row->{$column}, ['local']);
                    }
                }
            });
        };

        $collectLocal(IncomingMail::withTrashed(), ['file_path', 'document_photo_path', 'receipt_signature_path']);
        $collectLocal(IncomingMailAttachment::query(), ['file_path']);
        $collectLocal(IncomingMailReturnRecipient::query(), ['signature_path']);
        $collectLocal(IncomingMailDispositionRecipient::query(), ['signature_path']);
        $collectLocal(OutgoingMail::withTrashed(), ['file_path']);
        $collectLocal(OutgoingMailAttachment::query(), ['file_path']);
        $collectLocal(OutgoingMailReturnRecipient::query(), ['signature_path']);
        $collectLocal(OutgoingMailFileHistory::query(), ['file_path']);
        $collectLocal(Decree::withTrashed(), ['file_path']);
        $collectLocal(DecreeAttachment::query(), ['file_path']);
        $collectLocal(DecreeHistory::query(), ['previous_file_path']);

        BroadcastEmail::select(['attachments'])->chunk(200, static function ($rows) use ($register): void {
            foreach ($rows as $row) {
                foreach ($row->attachments ?? [] as $attachment) {
                    if (is_array($attachment) && ! empty($attachment['path'])) {
                        $register((string) $attachment['path'], ['public', 'local']);
                    }
                }
            }
        });

        $result = [];
        foreach ($map as $path => $sources) {
            $result[] = [
                'path' => $path,
                'sources' => $sources,
            ];
        }

        return $result;
    }

    /**
     * Find the first source disk that currently contains the file.
     *
     * @param  array<int, string>  $sources
     */
    private function findSourceDisk(string $path, array $sources): ?string
    {
        foreach ($sources as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }
}
