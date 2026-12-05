<?php

namespace App\Console\Commands;

use App\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SyncStudentDefaultPasswords extends Command
{
    protected $signature = 'students:sync-default-passwords {--dry-run : Simulasikan tanpa mengubah password di database}';

    protected $description = 'Menyelaraskan kata sandi default akun siswa ke NISN (fallback NIS/NIK)';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $updated = 0;
        $alreadySynced = 0;
        $skippedNoUser = 0;

        Student::query()
            ->with('user')
            ->orderBy('id')
            ->chunkById(100, function ($students) use ($isDryRun, &$updated, &$alreadySynced, &$skippedNoUser): void {
                $updates = [];

                foreach ($students as $student) {
                    $user = $student->user;
                    if (! $user) {
                        $skippedNoUser++;

                        continue;
                    }

                    $defaultPassword = Student::getDefaultPassword($student->nisn, $student->nis, $student->nik);
                    if (Hash::check($defaultPassword, (string) $user->password)) {
                        $alreadySynced++;

                        continue;
                    }

                    $updates[] = [
                        'user' => $user,
                        'password' => $defaultPassword,
                    ];
                }

                if ($updates === []) {
                    return;
                }

                if ($isDryRun) {
                    $updated += count($updates);

                    return;
                }

                DB::transaction(function () use ($updates, &$updated): void {
                    foreach ($updates as $item) {
                        $item['user']->forceFill([
                            'password' => Hash::make($item['password']),
                        ])->save();
                        $updated++;
                    }
                });
            });

        $modeLabel = $isDryRun ? '[DRY-RUN] ' : '';
        $this->info("{$modeLabel}Selesai: {$updated} akun diperbarui, {$alreadySynced} sudah sesuai, {$skippedNoUser} tanpa user.");

        return self::SUCCESS;
    }
}
