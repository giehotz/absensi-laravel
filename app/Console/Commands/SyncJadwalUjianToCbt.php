<?php

namespace App\Console\Commands;

use App\Services\Ujian\UjianJadwalSyncService;
use Illuminate\Console\Command;

class SyncJadwalUjianToCbt extends Command
{
    protected $signature = 'cbt:sync-jadwal-ujian';

    protected $description = 'Sinkronkan seluruh jadwal ujian bermetode CBT ke tabel cbt_schedules secara idempoten';

    public function handle(UjianJadwalSyncService $syncService): int
    {
        $count = $syncService->syncAllCbtJadwals();
        $this->info("Sinkronisasi selesai: {$count} jadwal CBT tersinkron.");

        return self::SUCCESS;
    }
}
