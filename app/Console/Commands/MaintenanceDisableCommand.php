<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\MaintenanceManager;
use Illuminate\Console\Command;

class MaintenanceDisableCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'maintenance:off';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nonaktifkan mode pemeliharaan (sistem kembali dibuka untuk semua pengguna)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        MaintenanceManager::disable();

        $this->newLine();
        $this->components->info('Mode Pemeliharaan BERHASIL DINONAKTIFKAN!');
        $this->line(' <fg=green>• Status:</> Sistem kembali normal dan dapat diakses oleh semua pengguna.');
        $this->newLine();

        return self::SUCCESS;
    }
}

