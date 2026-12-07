<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class CleanupExportsCommand extends Command
{
    protected $signature = 'app:cleanup-exports {--days=7 : Hapus berkas sementara/ekspor yang lebih lama dari N hari}';

    protected $description = 'Bersihkan berkas ekspor dan temporary lama dari penyimpanan internal.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $cutoff = Carbon::now()->subDays($days)->getTimestamp();

        $directories = [
            storage_path('app/private/exports'),
            storage_path('app/private/tmp'),
            storage_path('app/public/tmp'),
        ];

        $deleted = 0;

        foreach ($directories as $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            foreach (File::allFiles($dir) as $file) {
                $path = $file->getRealPath();
                if ($path && filemtime($path) !== false && filemtime($path) < $cutoff) {
                    if (@unlink($path)) {
                        $deleted++;
                    }
                }
            }
        }

        $this->info("Pembersihan selesai: {$deleted} berkas sementara (> {$days} hari) dihapus.");

        return self::SUCCESS;
    }
}
