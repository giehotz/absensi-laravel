<?php

namespace App\Services\Ujian;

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

    public function syncToLinkedCbtSchedule(UjianJadwal $jadwal): void
    {
        $linked = CbtSchedule::query()->where('ujian_jadwal_id', $jadwal->id)->get();
        if ($linked->isEmpty()) {
            return;
        }

        $dateStr = Carbon::parse($jadwal->tanggal_ujian)->format('Y-m-d');
        $startTime = substr((string) ($jadwal->jam_mulai ?: '07:30'), 0, 5);
        $endTime = substr((string) ($jadwal->jam_selesai ?: '09:30'), 0, 5);

        $updates = [
            'start_date' => Carbon::parse("{$dateStr} {$startTime}"),
            'end_date' => Carbon::parse("{$dateStr} {$endTime}"),
            'duration_minutes' => (int) ($jadwal->durasi_menit ?: 60),
            'jam_ke' => (int) ($jadwal->sesi_ke ?: 1),
        ];

        if ($jadwal->metode_ujian === 'tertulis') {
            $updates['is_active'] = false;
        }

        foreach ($linked as $cbtSchedule) {
            $cbtSchedule->update($updates);
        }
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
            }
        }

        return $updated;
    }
}
