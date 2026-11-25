<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\MaintenanceManager;
use Illuminate\Console\Command;

class MaintenanceEnableCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'maintenance:on 
                            {--message= : Pesan khusus pemeliharaan} 
                            {--title= : Judul halaman pemeliharaan} 
                            {--end= : Estimasi waktu selesai (contoh: 15:00 WIB)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Aktifkan mode pemeliharaan (hanya role master/direksi yang dapat mengakses sistem)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $message = $this->option('message');
        $title = $this->option('title');
        $endTime = $this->option('end');

        MaintenanceManager::enable(
            message: $message ?: null,
            title: $title ?: null,
            endTime: $endTime ?: null,
            by: 'CLI / Artisan'
        );

        $status = MaintenanceManager::status();

        $this->newLine();
        $this->components->info('Mode Pemeliharaan (Maintenance) BERHASIL DIAKTIFKAN!');
        $this->line(" <fg=yellow>• Judul:</>    {$status['title']}");
        $this->line(" <fg=yellow>• Pesan:</>    {$status['message']}");
        $this->line(" <fg=yellow>• Selesai:</>  " . ($status['end_time'] ?: 'Tidak ditentukan'));
        $this->line(" <fg=cyan>• Akses:</>    Khusus akun role MASTER / DIREKSI.");
        $this->newLine();

        return self::SUCCESS;
    }
}

