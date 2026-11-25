<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\MaintenanceManager;
use Illuminate\Console\Command;

class MaintenanceStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'maintenance:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cek status mode pemeliharaan saat ini';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $status = MaintenanceManager::status();

        $this->newLine();
        if ($status['is_enabled']) {
            $this->components->warn('Status: MODE PEMELIHARAAN AKTIF');
            $this->line(" <fg=yellow>• Judul:</>        {$status['title']}");
            $this->line(" <fg=yellow>• Pesan:</>        {$status['message']}");
            $this->line(" <fg=yellow>• Selesai:</>      " . ($status['end_time'] ?: 'Tidak ditentukan'));
            $this->line(" <fg=yellow>• Diaktifkan:</>   " . ($status['enabled_at'] ?: '-'));
            $this->line(" <fg=yellow>• Oleh:</>         " . ($status['enabled_by'] ?: '-'));
            $this->line(' <fg=cyan>• Hak Akses:</>   Hanya role MASTER / DIREKSI.');
        } else {
            $this->components->info('Status: NORMAL (Mode pemeliharaan tidak aktif)');
            $this->line(' Sistem terbuka untuk semua staf dan direksi.');
        }
        $this->newLine();

        return self::SUCCESS;
    }
}

