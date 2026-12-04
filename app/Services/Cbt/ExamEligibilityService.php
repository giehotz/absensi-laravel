<?php

namespace App\Services\Cbt;

use App\Models\AcademicYear;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Student;
use App\Models\Ujian\UjianPeserta;
use App\Models\Ujian\UjianSesi;
use Illuminate\Support\Collection;

class ExamEligibilityService
{
    public const STATE_FINISHED = 'SUDAH_SELESAI';

    public const STATE_NOT_STARTED = 'BELUM_DIMULAI';

    public const STATE_ENDED = 'SUDAH_BERAKHIR';

    public const STATE_SESSION_NOT_STARTED = 'SESI_BELUM_DIMULAI';

    public const STATE_SESSION_ENDED = 'SESI_SUDAH_BERAKHIR';

    public const STATE_WAITING = 'MENUNGGU';

    public const STATE_RESUME = 'LANJUTKAN';

    public const STATE_START = 'KERJAKAN';

    /**
     * Ambil seluruh jadwal CBT aktif yang berhak diikuti siswa beserta status tombolnya.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getEligibleSchedulesForStudent(Student $student, ?int $academicYearId = null): Collection
    {
        $activeYearId = $academicYearId ?? AcademicYear::activeSemester()?->id;

        $schedules = CbtSchedule::query()
            ->with(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode'])
            ->where('is_active', true)
            ->whereNotNull('cbt_question_bank_id')
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->orderBy('start_date')
            ->orderBy('jam_ke')
            ->orderBy('id')
            ->get();

        if ($schedules->isEmpty()) {
            return collect();
        }

        $periodeIds = $schedules->pluck('ujian_periode_id')->filter()->unique()->values()->all();
        $pesertaByPeriode = empty($periodeIds)
            ? collect()
            : UjianPeserta::with('ruang')
                ->where('student_id', $student->id)
                ->whereIn('ujian_periode_id', $periodeIds)
                ->get()
                ->keyBy('ujian_periode_id');

        $sesiMap = UjianSesi::query()
            ->where('is_active', true)
            ->get()
            ->keyBy('sesi_ke');

        $eligibleSchedules = $schedules->filter(function (CbtSchedule $schedule) use ($student, $pesertaByPeriode): bool {
            $bank = $schedule->questionBank;
            if (! $bank || ! $bank->is_active || ! $bank->is_questions_ready) {
                return false;
            }

            // 1. Cek kelas sasaran
            $targetClassIds = array_map('intval', $bank->target_class_ids ?? []);
            if (! empty($targetClassIds) && ! in_array((int) $student->school_class_id, $targetClassIds, true)) {
                return false;
            }

            // 2. Cek kelayakan peserta jika jadwal terikat ujian_periode_id
            if ($schedule->ujian_periode_id !== null) {
                /** @var UjianPeserta|null $peserta */
                $peserta = $pesertaByPeriode->get($schedule->ujian_periode_id);
                if (! $peserta || ! $peserta->is_eligible) {
                    return false;
                }
            }

            // 3. Filter agama (soal_agama / religion_filter)
            $religionFilter = mb_strtolower(trim((string) ($bank->religion_filter ?? '')));
            if (! in_array($religionFilter, ['', '-', '0', 'umum', 'semua'], true)) {
                $studentReligion = mb_strtolower(trim((string) ($student->religion ?? '')));
                if ($studentReligion === '' || $studentReligion !== $religionFilter) {
                    return false;
                }
            }

            return true;
        })->values();

        if ($eligibleSchedules->isEmpty()) {
            return collect();
        }

        $durationsBySchedule = CbtStudentDuration::query()
            ->where('student_id', $student->id)
            ->whereIn('cbt_schedule_id', $eligibleSchedules->pluck('id'))
            ->get()
            ->keyBy('cbt_schedule_id');

        return $eligibleSchedules->map(function (CbtSchedule $schedule) use ($student, $pesertaByPeriode, $sesiMap, $eligibleSchedules, $durationsBySchedule): array {
            /** @var UjianPeserta|null $peserta */
            $peserta = $schedule->ujian_periode_id ? $pesertaByPeriode->get($schedule->ujian_periode_id) : null;
            /** @var UjianSesi|null $sesi */
            $sesi = ($peserta && $peserta->sesi) ? $sesiMap->get((int) $peserta->sesi) : null;

            $state = $this->resolveButtonState($schedule, $student, $peserta, $sesi, $eligibleSchedules, $durationsBySchedule);

            return [
                'schedule' => $schedule,
                'peserta' => $peserta,
                'sesi' => $sesi,
                'duration' => $durationsBySchedule->get($schedule->id),
                'state' => $state,
            ];
        });
    }

    /**
     * Evaluasi state machine status tombol ujian per jadwal.
     *
     * @param  Collection<int, CbtSchedule>  $allStudentSchedules
     * @param  Collection<int, CbtStudentDuration>  $durationsBySchedule
     * @return array{code: string, label: string, can_enter: bool, badge_class: string, reason: ?string}
     */
    public function resolveButtonState(
        CbtSchedule $schedule,
        Student $student,
        ?UjianPeserta $peserta,
        ?UjianSesi $sesi,
        Collection $allStudentSchedules,
        Collection $durationsBySchedule
    ): array {
        /** @var CbtStudentDuration|null $duration */
        $duration = $durationsBySchedule->get($schedule->id);

        // 1. Sudah selesai
        if ($duration && $duration->status === CbtStudentDuration::STATUS_FINISHED) {
            return [
                'code' => self::STATE_FINISHED,
                'label' => 'SUDAH SELESAI',
                'can_enter' => false,
                'badge_class' => 'bg-emerald-200 text-emerald-950 border-black',
                'reason' => null,
            ];
        }

        $now = now();

        // 2. Belum dimulai secara tanggal jadwal
        if ($schedule->start_date && $now->lt($schedule->start_date)) {
            return [
                'code' => self::STATE_NOT_STARTED,
                'label' => 'BELUM DIMULAI',
                'can_enter' => false,
                'badge_class' => 'bg-slate-200 text-slate-800 border-black',
                'reason' => 'Ujian dibuka mulai '.$schedule->start_date->format('d/m/Y H:i'),
            ];
        }

        // 3. Sudah berakhir (dan belum pernah mulai)
        if ($schedule->end_date && $now->gt($schedule->end_date) && (! $duration || $duration->status === CbtStudentDuration::STATUS_NOT_STARTED)) {
            return [
                'code' => self::STATE_ENDED,
                'label' => 'SUDAH BERAKHIR',
                'can_enter' => false,
                'badge_class' => 'bg-rose-200 text-rose-950 border-black',
                'reason' => 'Batas akhir ujian telah lewat pada '.$schedule->end_date->format('d/m/Y H:i'),
            ];
        }

        // 4. Cek jam sesi siswa dari ujian_sesi
        if ($sesi && $sesi->jam_mulai && $sesi->jam_selesai) {
            $today = $now->toDateString();
            $sesiStart = $now->copy()->setTimeFromTimeString((string) $sesi->jam_mulai);
            $sesiEnd = $now->copy()->setTimeFromTimeString((string) $sesi->jam_selesai);

            if ($now->lt($sesiStart)) {
                return [
                    'code' => self::STATE_SESSION_NOT_STARTED,
                    'label' => 'SESI BELUM DIMULAI',
                    'can_enter' => false,
                    'badge_class' => 'bg-amber-100 text-amber-950 border-black',
                    'reason' => "Sesi {$sesi->nama_sesi} dimulai pukul ".substr((string) $sesi->jam_mulai, 0, 5),
                ];
            }

            if ($now->gt($sesiEnd) && (! $duration || $duration->status === CbtStudentDuration::STATUS_NOT_STARTED)) {
                return [
                    'code' => self::STATE_SESSION_ENDED,
                    'label' => 'SESI SUDAH BERAKHIR',
                    'can_enter' => false,
                    'badge_class' => 'bg-rose-200 text-rose-950 border-black',
                    'reason' => "Sesi {$sesi->nama_sesi} berakhir pukul ".substr((string) $sesi->jam_selesai, 0, 5)." ({$today})",
                ];
            }
        }

        // 5. Cek urutan jam_ke pada hari/tanggal yang sama
        if ((int) $schedule->jam_ke > 1 && $schedule->start_date) {
            $scheduleDate = $schedule->start_date->toDateString();
            $blockingSchedule = $allStudentSchedules->first(function (CbtSchedule $other) use ($schedule, $scheduleDate, $durationsBySchedule): bool {
                if ((int) $other->id === (int) $schedule->id) {
                    return false;
                }
                if ((int) $other->ujian_periode_id !== (int) $schedule->ujian_periode_id) {
                    return false;
                }
                if (! $other->start_date || $other->start_date->toDateString() !== $scheduleDate) {
                    return false;
                }
                if ((int) $other->jam_ke >= (int) $schedule->jam_ke) {
                    return false;
                }
                $otherDuration = $durationsBySchedule->get($other->id);

                return ! $otherDuration || $otherDuration->status !== CbtStudentDuration::STATUS_FINISHED;
            });

            if ($blockingSchedule) {
                return [
                    'code' => self::STATE_WAITING,
                    'label' => 'MENUNGGU',
                    'can_enter' => false,
                    'badge_class' => 'bg-amber-200 text-amber-950 border-black',
                    'reason' => "Menunggu ujian jam ke-{$blockingSchedule->jam_ke} selesai terlebih dahulu.",
                ];
            }
        }

        // 6. Sedang mengerjakan
        if ($duration && $duration->status === CbtStudentDuration::STATUS_IN_PROGRESS) {
            return [
                'code' => self::STATE_RESUME,
                'label' => 'LANJUTKAN',
                'can_enter' => true,
                'badge_class' => 'bg-[#FFD43B] text-black border-black',
                'reason' => null,
            ];
        }

        // 7. Siap dikerjakan
        return [
            'code' => self::STATE_START,
            'label' => 'KERJAKAN',
            'can_enter' => true,
            'badge_class' => 'bg-[#20C997] text-black border-black',
            'reason' => null,
        ];
    }

    /**
     * Cari entry kelayakan spesifik untuk 1 jadwal agar siswa tidak bisa bypass via URL langsung.
     *
     * @return array<string, mixed>|null
     */
    public function findEligibleScheduleForStudent(Student $student, CbtSchedule $schedule): ?array
    {
        return $this->getEligibleSchedulesForStudent($student, (int) $schedule->academic_year_id)
            ->first(fn (array $item): bool => (int) $item['schedule']->id === (int) $schedule->id);
    }
}
