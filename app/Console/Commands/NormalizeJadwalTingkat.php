<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianJadwalPengawas;
use App\Policies\CbtSchedulePolicy;
use App\Services\Ujian\TingkatParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NormalizeJadwalTingkat extends Command
{
    /**
     * @var string
     */
    protected $signature = 'ujian:normalize-jadwal-tingkat {--dry-run : Pratinjau perubahan tanpa menulis ke database}';

    /**
     * @var string
     */
    protected $description = 'Memecah jadwal ujian multi-tingkat menjadi baris atomik 1 tingkat per baris serta memigrasikan penugasan pengawas ruang.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $jadwals = UjianJadwal::query()
            ->with(['periode', 'cbtSchedule.questionBank', 'pengawas.ruang.schoolClass'])
            ->whereNull('school_class_id')
            ->whereNotNull('tingkat')
            ->orderBy('id')
            ->get();

        $normalizedSingle = 0;
        $splitSources = 0;
        $createdRows = 0;
        $migratedPengawas = 0;
        $skippedLocked = 0;
        $unmappedWarnings = [];

        foreach ($jadwals as $jadwal) {
            $levels = TingkatParser::parse($jadwal->tingkat);

            if ($levels === []) {
                $this->warn("Jadwal #{$jadwal->id}: tingkat '{$jadwal->tingkat}' tidak dikenali, dilewati.");

                continue;
            }

            // Kasus 1: Sudah 1 tingkat, normalisasi format jika perlu (mis. "Kelas 4" -> "4")
            if (count($levels) === 1) {
                if ((string) $jadwal->tingkat !== $levels[0]) {
                    if ($dryRun) {
                        $this->line("[DRY-RUN] Normalisasi Jadwal #{$jadwal->id}: '{$jadwal->tingkat}' -> '{$levels[0]}'");
                    } else {
                        $jadwal->tingkat = $levels[0];
                        $jadwal->save();
                    }
                    $normalizedSingle++;
                }

                continue;
            }

            // Kasus 2: Multi-tingkat gabungan (mis. "3,4,5,6" atau "3-6")
            if ($jadwal->cbtSchedule && $jadwal->cbtSchedule->studentDurations()->exists()) {
                $this->warn("Jadwal #{$jadwal->id} ('{$jadwal->tingkat}') dilewati karena sudah memiliki sesi ujian siswa (studentDurations).");
                $skippedLocked++;

                continue;
            }

            if ($dryRun) {
                $this->line("[DRY-RUN] Pecah Jadwal #{$jadwal->id} ('{$jadwal->tingkat}') menjadi tingkat: ".implode(', ', $levels)." (pengawas: {$jadwal->pengawas->count()} baris).");
                $splitSources++;
                $createdRows += count($levels);

                continue;
            }

            DB::transaction(function () use (
                $jadwal,
                $levels,
                &$splitSources,
                &$createdRows,
                &$migratedPengawas,
                &$unmappedWarnings
            ): void {
                $mappedPengawasIds = [];
                $oldCbt = $jadwal->cbtSchedule;

                foreach ($levels as $lvl) {
                    $metode = $jadwal->periode
                        ? $jadwal->periode->resolveMetodeFor($lvl, null)
                        : ($jadwal->metode_ujian ?: ((int) $lvl >= 4 ? 'cbt' : 'tertulis'));

                    $existing = UjianJadwal::query()
                        ->where('ujian_periode_id', $jadwal->ujian_periode_id)
                        ->where('tanggal_ujian', $jadwal->tanggal_ujian?->format('Y-m-d'))
                        ->where('jam_mulai', $jadwal->jam_mulai)
                        ->where('jam_selesai', $jadwal->jam_selesai)
                        ->whereNull('school_class_id')
                        ->where('tingkat', $lvl)
                        ->when(
                            $jadwal->subject_id !== null,
                            fn ($q) => $q->where('subject_id', $jadwal->subject_id),
                            fn ($q) => $q->where('nama_mapel_kustom', $jadwal->nama_mapel_kustom)
                        )
                        ->first();

                    if ($existing) {
                        $targetJadwal = $existing;
                    } else {
                        $targetJadwal = UjianJadwal::create([
                            'ujian_periode_id' => $jadwal->ujian_periode_id,
                            'subject_id' => $jadwal->subject_id,
                            'nama_mapel_kustom' => $jadwal->nama_mapel_kustom,
                            'school_class_id' => null,
                            'tingkat' => $lvl,
                            'tanggal_ujian' => $jadwal->tanggal_ujian?->format('Y-m-d'),
                            'jam_mulai' => $jadwal->jam_mulai,
                            'jam_selesai' => $jadwal->jam_selesai,
                            'sesi_ke' => $jadwal->sesi_ke,
                            'durasi_menit' => $jadwal->durasi_menit,
                            'jenis_soal' => $jadwal->jenis_soal,
                            'metode_ujian' => $metode,
                            'catatan' => $jadwal->catatan,
                        ]);
                        $createdRows++;

                        if (
                            $metode === 'cbt'
                            && $oldCbt
                            && $oldCbt->cbt_question_bank_id
                            && $oldCbt->questionBank
                            && CbtSchedulePolicy::bankMatchesUjianJadwal($oldCbt->questionBank, $targetJadwal)
                        ) {
                            $newCbt = $targetJadwal->cbtSchedule()->first();
                            if ($newCbt && $newCbt->cbt_question_bank_id === null) {
                                $newCbt->update([
                                    'cbt_question_bank_id' => $oldCbt->cbt_question_bank_id,
                                    'min_finish_minutes' => $oldCbt->min_finish_minutes,
                                    'max_violations' => $oldCbt->max_violations,
                                ]);
                            }
                        }
                    }

                    // Klon/pindahkan baris ujian_jadwal_pengawas yang ruangnya cocok dengan tingkat jadwal baru
                    foreach ($jadwal->pengawas as $pengawas) {
                        if ($pengawas->ruang && $pengawas->ruang->matchesJadwal($targetJadwal)) {
                            UjianJadwalPengawas::firstOrCreate(
                                [
                                    'ujian_jadwal_id' => $targetJadwal->id,
                                    'ujian_ruang_id' => $pengawas->ujian_ruang_id,
                                ],
                                [
                                    'pengawas_1_id' => $pengawas->pengawas_1_id,
                                    'pengawas_2_id' => $pengawas->pengawas_2_id,
                                    'assignment_source' => $pengawas->assignment_source,
                                    'is_locked' => $pengawas->is_locked,
                                    'status_p1' => $pengawas->status_p1,
                                    'status_p2' => $pengawas->status_p2,
                                    'check_in_p1_at' => $pengawas->check_in_p1_at,
                                    'check_in_p2_at' => $pengawas->check_in_p2_at,
                                    'status_kehadiran' => $pengawas->status_kehadiran,
                                    'pengawas_pengganti' => $pengawas->pengawas_pengganti,
                                    'pengawas_pengganti_1' => $pengawas->pengawas_pengganti_1,
                                    'pengawas_pengganti_2' => $pengawas->pengawas_pengganti_2,
                                    'catatan' => $pengawas->catatan,
                                ]
                            );
                            $mappedPengawasIds[$pengawas->id] = true;
                            $migratedPengawas++;
                        }
                    }
                }

                // Laporkan penugasan ruang yang tidak cocok ke tingkat mana pun agar tidak hilang diam-diam
                foreach ($jadwal->pengawas as $pengawas) {
                    if (! isset($mappedPengawasIds[$pengawas->id])) {
                        $ruangNama = $pengawas->ruang?->nama_ruang ?? $pengawas->ruang?->kode_ruang ?? "ID {$pengawas->ujian_ruang_id}";
                        $unmappedWarnings[] = "Jadwal #{$jadwal->id} ('{$jadwal->tingkat}'): penugasan pengawas ruang '{$ruangNama}' tidak terpetakan ke tingkat mana pun.";
                    }
                }

                $jadwal->pengawas()->delete();
                $jadwal->delete();
                $splitSources++;
            });
        }

        foreach ($unmappedWarnings as $warning) {
            $this->warn($warning);
        }

        $prefix = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$prefix}Selesai: {$normalizedSingle} tunggal dinormalisasi, {$splitSources} jadwal gabungan dipecah menjadi {$createdRows} baris atomik, {$migratedPengawas} penugasan pengawas dimigrasikan, {$skippedLocked} dilewati (terkunci sesi siswa).");

        return self::SUCCESS;
    }
}
