<?php

namespace App\Services\Ujian;

use App\Models\AcademicYear;
use App\Models\Cbt\CbtSchedule;
use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianPeriode;
use Carbon\Carbon;

class UjianJadwalSyncService
{
    public function resolveMetodeForJadwal(UjianJadwal $jadwal): string
    {
        $periode = $jadwal->periode ?? UjianPeriode::query()->find($jadwal->ujian_periode_id);
        if (! $periode) {
            return 'tertulis';
        }

        if ($jadwal->school_class_id) {
            $level = $jadwal->schoolClass?->level;

            return $periode->resolveMetodeFor($level, (int) $jadwal->school_class_id);
        }

        $levels = array_values(array_filter(array_map('trim', explode(',', (string) $jadwal->tingkat))));
        foreach ($levels as $lvl) {
            if ($periode->resolveMetodeFor($lvl, null) === 'cbt') {
                return 'cbt';
            }
        }

        return 'tertulis';
    }

    public function syncFromUjianJadwal(UjianJadwal $jadwal): ?CbtSchedule
    {
        $existing = CbtSchedule::query()->where('ujian_jadwal_id', $jadwal->id)->first();

        if ($jadwal->metode_ujian !== 'cbt') {
            if (! $existing) {
                return null;
            }

            $isEmptyDraft = $existing->cbt_question_bank_id === null
                && ! $existing->studentDurations()->exists()
                && ! $existing->examLogs()->exists();

            if ($isEmptyDraft) {
                $existing->delete();

                return null;
            }

            $existing->update(['is_active' => false]);

            return $existing;
        }

        $periode = $jadwal->periode ?? UjianPeriode::query()->find($jadwal->ujian_periode_id);
        if (! $periode || ! $periode->ujian_jenis_id) {
            return null;
        }

        $academicYearId = $periode->academic_year_id
            ?? AcademicYear::activeSemester()?->id
            ?? AcademicYear::query()->orderByDesc('start_date')->value('id');

        if (! $academicYearId) {
            return null;
        }

        $dateStr = Carbon::parse($jadwal->tanggal_ujian)->format('Y-m-d');
        $startTime = substr((string) ($jadwal->jam_mulai ?: '07:30'), 0, 5);
        $endTime = substr((string) ($jadwal->jam_selesai ?: '09:30'), 0, 5);

        $derived = [
            'academic_year_id' => (int) $academicYearId,
            'ujian_periode_id' => (int) $periode->id,
            'ujian_jenis_id' => (int) $periode->ujian_jenis_id,
            'start_date' => Carbon::parse("{$dateStr} {$startTime}"),
            'end_date' => Carbon::parse("{$dateStr} {$endTime}"),
            'duration_minutes' => (int) ($jadwal->durasi_menit ?: 60),
            'jam_ke' => (int) ($jadwal->sesi_ke ?: 1),
        ];

        if ($existing) {
            $existing->update($derived);

            return $existing;
        }

        return CbtSchedule::create($derived + [
            'ujian_jadwal_id' => $jadwal->id,
            'cbt_question_bank_id' => null,
            'min_finish_minutes' => 0,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'show_result' => false,
            'require_token' => true,
            'reset_login_lock' => false,
            'allow_repeat' => false,
            'is_active' => false,
            'is_recapped' => false,
        ]);
    }

    public function syncToLinkedCbtSchedule(UjianJadwal $jadwal): void
    {
        $this->syncFromUjianJadwal($jadwal);
    }

    public function syncPeriode(UjianPeriode $periode): int
    {
        $jadwals = UjianJadwal::query()
            ->where('ujian_periode_id', $periode->id)
            ->get();

        $synced = 0;
        foreach ($jadwals as $jadwal) {
            $jadwal->setRelation('periode', $periode);
            if ($this->syncFromUjianJadwal($jadwal) !== null) {
                $synced++;
            }
        }

        return $synced;
    }

    public function syncAllCbtJadwals(): int
    {
        $jadwals = UjianJadwal::query()
            ->with('periode')
            ->where('metode_ujian', 'cbt')
            ->get();

        $synced = 0;
        foreach ($jadwals as $jadwal) {
            if ($this->syncFromUjianJadwal($jadwal) !== null) {
                $synced++;
            }
        }

        return $synced;
    }

    public function applyRulesToExistingJadwals(UjianPeriode $periode): int
    {
        $jadwals = UjianJadwal::query()
            ->with('schoolClass')
            ->where('ujian_periode_id', $periode->id)
            ->get();

        $updated = 0;
        foreach ($jadwals as $jadwal) {
            $jadwal->setRelation('periode', $periode);
            $targetMetode = $this->resolveMetodeForJadwal($jadwal);
            if ($jadwal->metode_ujian !== $targetMetode) {
                $jadwal->update(['metode_ujian' => $targetMetode]);
                $updated++;
            } elseif ($targetMetode === 'cbt') {
                $this->syncFromUjianJadwal($jadwal);
            }
        }

        return $updated;
    }
}
