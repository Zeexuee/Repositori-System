<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class MaintenanceManager
{
    /**
     * Path to the maintenance state JSON file.
     */
    public static function stateFilePath(): string
    {
        return storage_path('framework/maintenance_state.json');
    }

    /**
     * Check if maintenance mode is currently active.
     */
    public static function isEnabled(): bool
    {
        $file = self::stateFilePath();

        if (file_exists($file) && is_file($file)) {
            $content = @file_get_contents($file);
            if ($content !== false) {
                $data = json_decode($content, true);
                if (is_array($data) && isset($data['is_enabled'])) {
                    return (bool) $data['is_enabled'];
                }
            }
        }

        // Fallback to environment variable if JSON file is not present
        return filter_var(env('MAINTENANCE_MODE', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Get the full maintenance configuration and status.
     *
     * @return array{
     *     is_enabled: bool,
     *     title: string,
     *     message: string,
     *     end_time: ?string,
     *     enabled_at: ?string,
     *     enabled_by: ?string
     * }
     */
    public static function status(): array
    {
        $defaultTitle = env('MAINTENANCE_TITLE', 'Sistem Sedang Dalam Pemeliharaan');
        $defaultMessage = env(
            'MAINTENANCE_MESSAGE',
            'Saat ini sistem sedang dalam proses pemeliharaan dan peningkatan performa berkala. Mohon maaf atas ketidaknyamanan ini, sistem akan segera kembali normal.'
        );
        $defaultEndTime = env('MAINTENANCE_END_TIME', null);

        $file = self::stateFilePath();
        if (file_exists($file) && is_file($file)) {
            $content = @file_get_contents($file);
            if ($content !== false) {
                $data = json_decode($content, true);
                if (is_array($data)) {
                    return [
                        'is_enabled' => (bool) ($data['is_enabled'] ?? false),
                        'title' => !empty($data['title']) ? (string) $data['title'] : $defaultTitle,
                        'message' => !empty($data['message']) ? (string) $data['message'] : $defaultMessage,
                        'end_time' => !empty($data['end_time']) ? (string) $data['end_time'] : $defaultEndTime,
                        'enabled_at' => $data['enabled_at'] ?? null,
                        'enabled_by' => $data['enabled_by'] ?? null,
                    ];
                }
            }
        }

        return [
            'is_enabled' => filter_var(env('MAINTENANCE_MODE', false), FILTER_VALIDATE_BOOLEAN),
            'title' => $defaultTitle,
            'message' => $defaultMessage,
            'end_time' => $defaultEndTime,
            'enabled_at' => null,
            'enabled_by' => null,
        ];
    }

    /**
     * Enable maintenance mode with customizable parameters.
     */
    public static function enable(
        ?string $message = null,
        ?string $title = null,
        ?string $endTime = null,
        ?string $by = null
    ): void {
        $current = self::status();

        $payload = [
            'is_enabled' => true,
            'title' => $title ?: ($current['title'] ?: 'Sistem Sedang Dalam Pemeliharaan'),
            'message' => $message ?: ($current['message'] ?: 'Saat ini sistem sedang dalam proses pemeliharaan dan peningkatan performa berkala. Mohon maaf atas ketidaknyamanan ini, sistem akan segera kembali normal.'),
            'end_time' => $endTime !== null ? $endTime : $current['end_time'],
            'enabled_at' => Carbon::now()->toIso8601String(),
            'enabled_by' => $by ?: 'Administrator',
        ];

        self::writeStateFile($payload);
    }

    /**
     * Disable maintenance mode.
     */
    public static function disable(): void
    {
        $current = self::status();
        $current['is_enabled'] = false;

        self::writeStateFile($current);
    }

    /**
     * Update maintenance settings without changing the active state unless requested.
     */
    public static function updateSettings(
        bool $isEnabled,
        ?string $title = null,
        ?string $message = null,
        ?string $endTime = null,
        ?string $by = null
    ): void {
        $payload = [
            'is_enabled' => $isEnabled,
            'title' => $title ?: 'Sistem Sedang Dalam Pemeliharaan',
            'message' => $message ?: 'Saat ini sistem sedang dalam proses pemeliharaan dan peningkatan performa berkala. Mohon maaf atas ketidaknyamanan ini, sistem akan segera kembali normal.',
            'end_time' => $endTime ?: null,
            'enabled_at' => $isEnabled ? Carbon::now()->toIso8601String() : null,
            'enabled_by' => $isEnabled ? ($by ?: 'Administrator') : null,
        ];

        self::writeStateFile($payload);
    }

    /**
     * Write state array to JSON file safely.
     *
     * @param array<string, mixed> $data
     */
    protected static function writeStateFile(array $data): void
    {
        $file = self::stateFilePath();
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
