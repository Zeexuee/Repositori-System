<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Centralized storage helper for mail documents, signatures, and broadcast attachments.
 *
 * Allows switching seamlessly between local storage and S3-compatible storage (such as RustFS)
 * via environment configuration while keeping a safe fallback to local disks during migration.
 */
final class DocumentStorage
{
    /**
     * Primary disk name used for incoming/outgoing mail documents and signatures.
     */
    public static function diskName(): string
    {
        return (string) config('filesystems.documents_disk', 'local');
    }

    /**
     * Primary disk instance used for mail documents and signatures.
     */
    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    /**
     * Disk name used for broadcast email attachments.
     */
    public static function broadcastDiskName(): string
    {
        return (string) config('filesystems.broadcast_disk', 'public');
    }

    /**
     * Store an uploaded file on the configured disk.
     */
    public static function storeUploadedFile(UploadedFile $file, string $directory, ?string $disk = null): string
    {
        $targetDisk = $disk ?? self::diskName();
        $storedPath = $file->store($directory, $targetDisk);

        if ($storedPath === false || $storedPath === '') {
            throw new RuntimeException("Gagal menyimpan berkas ke disk [{$targetDisk}].");
        }

        return $storedPath;
    }

    /**
     * Write raw file contents onto the configured disk.
     */
    public static function put(string $path, string $contents, ?string $disk = null): bool
    {
        $targetDisk = $disk ?? self::diskName();
        self::forgetSizeCache($targetDisk, $path);

        return Storage::disk($targetDisk)->put($path, $contents);
    }

    /**
     * Delete one or more paths from the configured disk (and legacy local disk if migrating).
     *
     * @param  string|array<int, string>  $paths
     */
    public static function delete(string|array $paths, ?string $disk = null): void
    {
        $targets = array_values(array_filter((array) $paths, static fn ($p): bool => is_string($p) && $p !== ''));

        if ($targets === []) {
            return;
        }

        $primaryDisk = $disk ?? self::diskName();
        Storage::disk($primaryDisk)->delete($targets);

        foreach ($targets as $target) {
            self::forgetSizeCache($primaryDisk, $target);
        }

        if ($disk === null && $primaryDisk !== 'local') {
            foreach ($targets as $target) {
                if (Storage::disk('local')->exists($target)) {
                    Storage::disk('local')->delete($target);
                }
            }
        }
    }

    /**
     * Resolve which storage disk currently holds the given relative path.
     *
     * @param  array<int, string>  $fallbackDisks
     */
    public static function resolveDiskForPath(
        ?string $path,
        ?string $preferredDisk = null,
        array $fallbackDisks = ['local']
    ): ?string {
        if ($path === null || $path === '') {
            return null;
        }

        $primary = $preferredDisk ?? self::diskName();
        $candidates = array_values(array_unique(array_merge([$primary], $fallbackDisks)));

        foreach ($candidates as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    /**
     * Get the file size in bytes (cached on remote disks to avoid repeated HEAD requests).
     */
    public static function size(?string $path): ?int
    {
        if ($path === null || $path === '') {
            return null;
        }

        $primary = self::diskName();
        $driver = (string) config("filesystems.disks.{$primary}.driver", 'local');

        if ($driver === 'local' || app()->runningUnitTests()) {
            $disk = self::resolveDiskForPath($path, $primary);

            return $disk !== null ? (int) Storage::disk($disk)->size($path) : null;
        }

        return Cache::remember(self::sizeCacheKey($primary, $path), now()->addHours(12), function () use ($path, $primary): ?int {
            $disk = self::resolveDiskForPath($path, $primary);

            return $disk !== null ? (int) Storage::disk($disk)->size($path) : null;
        });
    }

    private static function forgetSizeCache(string $disk, string $path): void
    {
        Cache::forget(self::sizeCacheKey($disk, $path));
    }

    private static function sizeCacheKey(string $disk, string $path): string
    {
        return 'doc_storage_size:'.md5($disk.':'.$path);
    }
}
