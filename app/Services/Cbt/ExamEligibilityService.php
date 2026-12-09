<?php

namespace App\Services\Cbt;

use App\Models\AcademicYear;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Student;
use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianPeriode;
use App\Models\Ujian\UjianPeserta;
use App\Models\Ujian\UjianSesi;
use App\Services\Ujian\ClassLabelResolver;
use App\Services\Ujian\TingkatParser;
use Carbon\Carbon;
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

    public const STATE_NOT_ELIGIBLE = 'TIDAK_ELIGIBLE';

    public const STATE_PREPARATION = 'PERSIAPAN';

    public const STATE_INACTIVE = 'NONAKTIF';

    /**
     * Ambil seluruh jadwal CBT aktif yang berhak diikuti siswa beserta status tombolnya.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getEligibleSchedulesForStudent(Student $student, ?int $academicYearId = null): Collection
    {
        $activeYearId = $academicYearId ?? AcademicYear::activeSemester()?->id;

        $schedules = CbtSchedule::query()
            ->with(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode', 'ujianJadwal'])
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

            if (! $this->matchesStudentTarget($student, $schedule->ujianJadwal, $bank)) {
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

            return $this->matchesReligionFilter($student, $bank);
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
     * Hitung secara ringan jadwal CBT aktif hari ini yang layak diikuti siswa
     * (sedang berlangsung atau terjadwal hari ini, serta belum diselesaikan).
     */
    public function countTodayActiveSchedulesForStudent(Student $student, ?int $academicYearId = null): int
    {
        $student->loadMissing('schoolClass');

        $now = now();
        $startOfToday = $now->copy()->startOfDay();
        $endOfToday = $now->copy()->endOfDay();
        $activeYearId = $academicYearId ?? AcademicYear::activeSemester()?->id;

        $schedules = CbtSchedule::query()
            ->with([
                'questionBank:id,is_active,is_questions_ready,target_class_ids,religion_filter',
                'ujianJadwal:id,school_class_id,tingkat',
            ])
            ->whereNotNull('cbt_question_bank_id')
            ->where('is_active', true)
            ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '<=', $endOfToday))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $startOfToday))
            ->get(['id', 'academic_year_id', 'cbt_question_bank_id', 'ujian_periode_id', 'ujian_jadwal_id', 'start_date', 'end_date']);

        if ($schedules->isEmpty()) {
            return 0;
        }

        $periodeIds = $schedules->pluck('ujian_periode_id')->filter()->unique()->values()->all();
        $eligiblePeriodeIds = empty($periodeIds)
            ? []
            : UjianPeserta::query()
                ->where('student_id', $student->id)
                ->whereIn('ujian_periode_id', $periodeIds)
                ->where('is_eligible', true)
                ->pluck('ujian_periode_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

        $candidateIds = $schedules->filter(function (CbtSchedule $schedule) use ($student, $eligiblePeriodeIds): bool {
            $bank = $schedule->questionBank;
            if (! $bank || ! $bank->is_active || ! $bank->is_questions_ready) {
                return false;
            }
            if (! $this->matchesStudentTarget($student, $schedule->ujianJadwal, $bank)) {
                return false;
            }
            if ($schedule->ujian_periode_id !== null && ! in_array((int) $schedule->ujian_periode_id, $eligiblePeriodeIds, true)) {
                return false;
            }

            return $this->matchesReligionFilter($student, $bank);
        })->pluck('id')->values();

        if ($candidateIds->isEmpty()) {
            return 0;
        }

        $finishedIds = CbtStudentDuration::query()
            ->where('student_id', $student->id)
            ->whereIn('cbt_schedule_id', $candidateIds)
            ->where('status', CbtStudentDuration::STATUS_FINISHED)
            ->pluck('cbt_schedule_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $candidateIds->reject(fn ($id): bool => in_array((int) $id, $finishedIds, true))->count();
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

    /**
     * Ambil data jadwal lengkap untuk portal /cbt/siswa yang bersumber dari UjianJadwal (tab CBT)
     * beserta jadwal CBT mandiri/susulan yang aktif.
     *
     * @return array{
     *   periode: ?UjianPeriode,
     *   peserta: ?UjianPeserta,
     *   sesi: ?UjianSesi,
     *   items: Collection<int, array<string, mixed>>,
     *   grouped_by_date: Collection<string, array<string, mixed>>,
     *   counts: array{all: int, today: int, upcoming: int, finished: int, ready: int},
     *   default_tab: string
     * }
     */
    public function getStudentPortalScheduleData(Student $student): array
    {
        $activePeriode = UjianPeriode::query()
            ->with('jenis')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        $sesiMap = UjianSesi::query()
            ->where('is_active', true)
            ->get()
            ->keyBy('sesi_ke');

        $peserta = null;
        $sesi = null;
        if ($activePeriode) {
            $peserta = UjianPeserta::with('ruang')
                ->where('student_id', $student->id)
                ->where('ujian_periode_id', $activePeriode->id)
                ->first();

            if ($peserta && $peserta->sesi) {
                $sesi = $sesiMap->get((int) $peserta->sesi);
            }
        }

        $cbtJadwals = collect();
        if ($activePeriode) {
            $cbtJadwals = UjianJadwal::query()
                ->with([
                    'subject',
                    'schoolClass',
                    'cbtSchedule.questionBank.subject',
                    'cbtSchedule.ujianJenis',
                    'cbtSchedule.ujianPeriode',
                ])
                ->where('ujian_periode_id', $activePeriode->id)
                ->where('metode_ujian', 'cbt')
                ->orderBy('tanggal_ujian')
                ->orderBy('jam_mulai')
                ->orderBy('sesi_ke')
                ->orderBy('id')
                ->get()
                ->filter(function (UjianJadwal $jadwal) use ($student): bool {
                    $bank = $jadwal->cbtSchedule?->questionBank;

                    return $this->matchesStudentTarget($student, $jadwal, $bank)
                        && $this->matchesReligionFilter($student, $bank);
                })
                ->values();
        }

        $eligibleStandalone = $this->getEligibleSchedulesForStudent($student);
        $linkedScheduleIds = $cbtJadwals->pluck('cbtSchedule.id')->filter()->map(fn ($id): int => (int) $id)->all();

        $standaloneItems = $eligibleStandalone->filter(function (array $entry) use ($linkedScheduleIds): bool {
            /** @var CbtSchedule $sch */
            $sch = $entry['schedule'];

            return ! in_array((int) $sch->id, $linkedScheduleIds, true);
        })->values();

        $allScheduleIds = $cbtJadwals->pluck('cbtSchedule.id')
            ->merge($standaloneItems->pluck('schedule.id'))
            ->filter()
            ->unique()
            ->values();

        $durationsBySchedule = $allScheduleIds->isEmpty()
            ? collect()
            : CbtStudentDuration::query()
                ->where('student_id', $student->id)
                ->whereIn('cbt_schedule_id', $allScheduleIds)
                ->get()
                ->keyBy('cbt_schedule_id');

        $activeSchedulesForOrdering = $cbtJadwals->pluck('cbtSchedule')
            ->filter(fn (?CbtSchedule $s): bool => $s instanceof CbtSchedule && $s->is_active && $s->cbt_question_bank_id !== null)
            ->merge($standaloneItems->pluck('schedule'))
            ->unique('id')
            ->values();

        $todayKey = now()->toDateString();
        $items = collect();

        foreach ($cbtJadwals as $jadwal) {
            /** @var CbtSchedule|null $sch */
            $sch = $jadwal->cbtSchedule;
            $bank = $sch?->questionBank;

            if (! $peserta || ! $peserta->is_eligible) {
                $state = [
                    'code' => self::STATE_NOT_ELIGIBLE,
                    'label' => 'BELUM ELIGIBLE',
                    'can_enter' => false,
                    'badge_class' => 'bg-rose-200 text-rose-950 border-black',
                    'reason' => $peserta
                        ? 'Status peserta Anda pada periode ini belum dinyatakan eligible.'
                        : 'Anda belum terdaftar sebagai peserta pada periode ujian ini.',
                ];
            } elseif (! $sch || ! $sch->cbt_question_bank_id || ! $bank) {
                $state = [
                    'code' => self::STATE_PREPARATION,
                    'label' => 'MENUNGGU BANK SOAL',
                    'can_enter' => false,
                    'badge_class' => 'bg-[#FFF3BF] text-amber-950 border-black',
                    'reason' => 'Jadwal CBT sudah terjadwal. Menunggu panitia menautkan bank soal.',
                ];
            } elseif (! $bank->is_active) {
                $state = [
                    'code' => self::STATE_PREPARATION,
                    'label' => 'BANK SOAL NONAKTIF',
                    'can_enter' => false,
                    'badge_class' => 'bg-slate-200 text-slate-800 border-black',
                    'reason' => "Bank soal ({$bank->bank_code}) sedang dinonaktifkan.",
                ];
            } elseif (! $bank->is_questions_ready) {
                $state = [
                    'code' => self::STATE_PREPARATION,
                    'label' => 'BANK SOAL DRAFT',
                    'can_enter' => false,
                    'badge_class' => 'bg-[#FFF3BF] text-amber-950 border-black',
                    'reason' => "Bank soal ({$bank->bank_code}) sudah tertaut, namun belum dipublikasikan oleh guru/panitia.",
                ];
            } elseif (! $sch->is_active) {
                $state = [
                    'code' => self::STATE_INACTIVE,
                    'label' => 'BELUM DIAKTIFKAN',
                    'can_enter' => false,
                    'badge_class' => 'bg-slate-200 text-slate-800 border-black',
                    'reason' => 'Bank soal sudah tertaut, menunggu jadwal CBT diaktifkan oleh panitia.',
                ];
            } else {
                $state = $this->resolveButtonState($sch, $student, $peserta, $sesi, $activeSchedulesForOrdering, $durationsBySchedule);
            }

            $dateKey = $jadwal->tanggal_ujian?->toDateString() ?? ($sch?->start_date?->toDateString() ?? $todayKey);
            $jamMulai = $jadwal->jam_mulai ? substr((string) $jadwal->jam_mulai, 0, 5) : ($sch?->start_date?->format('H:i') ?? '00:00');
            $jamSelesai = $jadwal->jam_selesai ? substr((string) $jadwal->jam_selesai, 0, 5) : ($sch?->end_date?->format('H:i') ?? '00:00');

            $items->push([
                'ujian_jadwal' => $jadwal,
                'schedule' => $sch,
                'peserta' => $peserta,
                'sesi' => $sesi,
                'duration' => $sch ? $durationsBySchedule->get($sch->id) : null,
                'date_key' => $dateKey,
                'time_start' => $jamMulai,
                'time_range' => "{$jamMulai} - {$jamSelesai}",
                'jam_ke' => (int) ($jadwal->sesi_ke ?? $sch?->jam_ke ?? 1),
                'duration_minutes' => (int) ($sch?->duration_minutes ?? $jadwal->durasi_menit ?? 0),
                'mapel_name' => $jadwal->nama_mapel ?: ($bank?->subject?->name ?? 'Mata Pelajaran'),
                'jenis_name' => $activePeriode?->jenis?->nama_jenis ?? $sch?->ujianJenis?->nama_jenis ?? 'Ujian CBT',
                'target_label' => $jadwal->target_kelas,
                'require_token' => (bool) ($sch?->require_token ?? false),
                'show_result' => (bool) ($sch?->show_result ?? false),
                'state' => $state,
                'bucket' => $this->resolveBucket($state['code'], $dateKey, $todayKey),
                'priority_rank' => $this->resolvePriorityRank($state['code']),
            ]);
        }

        foreach ($standaloneItems as $entry) {
            /** @var CbtSchedule $sch */
            $sch = $entry['schedule'];
            $state = $entry['state'];
            $dateKey = $sch->start_date?->toDateString() ?? $todayKey;
            $jamMulai = $sch->start_date?->format('H:i') ?? '00:00';
            $jamSelesai = $sch->end_date?->format('H:i') ?? '00:00';

            $items->push([
                'ujian_jadwal' => null,
                'schedule' => $sch,
                'peserta' => $entry['peserta'],
                'sesi' => $entry['sesi'],
                'duration' => $entry['duration'],
                'date_key' => $dateKey,
                'time_start' => $jamMulai,
                'time_range' => "{$jamMulai} - {$jamSelesai}",
                'jam_ke' => (int) ($sch->jam_ke ?? 1),
                'duration_minutes' => (int) ($sch->duration_minutes ?? 0),
                'mapel_name' => $sch->questionBank?->subject?->name ?? 'Mata Pelajaran',
                'jenis_name' => $sch->ujianJenis?->nama_jenis ?? 'CBT Mandiri / Susulan',
                'target_label' => $student->schoolClass?->name ?? '-',
                'require_token' => (bool) $sch->require_token,
                'show_result' => (bool) $sch->show_result,
                'state' => $state,
                'bucket' => $this->resolveBucket($state['code'], $dateKey, $todayKey),
                'priority_rank' => $this->resolvePriorityRank($state['code']),
            ]);
        }

        $sortedItems = $items->sortBy([
            ['priority_rank', 'asc'],
            ['date_key', 'asc'],
            ['time_start', 'asc'],
            ['jam_ke', 'asc'],
        ])->values();

        $groupedByDate = $sortedItems
            ->groupBy('date_key')
            ->sortBy(function (Collection $dayItems, string $dateKey) use ($todayKey): array {
                if ($dateKey === $todayKey) {
                    return [0, $dateKey];
                }
                if ($dateKey > $todayKey) {
                    return [1, $dateKey];
                }

                // Tanggal lampau di bawah, terbaru lebih dulu
                return [2, (string) (99999999 - (int) str_replace('-', '', $dateKey))];
            })
            ->map(function (Collection $dayItems, string $dateKey) use ($todayKey): array {
                $carbonDate = Carbon::parse($dateKey)->locale('id');

                return [
                    'date_key' => $dateKey,
                    'date_label' => $carbonDate->translatedFormat('l, d F Y'),
                    'is_today' => $dateKey === $todayKey,
                    'items' => $dayItems->sortBy([
                        ['priority_rank', 'asc'],
                        ['time_start', 'asc'],
                        ['jam_ke', 'asc'],
                    ])->values(),
                ];
            });

        $readyItems = $sortedItems
            ->filter(fn (array $item): bool => (bool) ($item['state']['can_enter'] ?? false))
            ->values();

        $nextUpcomingItem = $readyItems->isEmpty()
            ? $sortedItems->first(fn (array $item): bool => in_array($item['state']['code'] ?? '', [
                self::STATE_WAITING,
                self::STATE_SESSION_NOT_STARTED,
                self::STATE_NOT_STARTED,
                self::STATE_PREPARATION,
                self::STATE_INACTIVE,
            ], true))
            : null;

        $counts = [
            'all' => $sortedItems->count(),
            'today' => $sortedItems->where('bucket', 'today')->count(),
            'upcoming' => $sortedItems->where('bucket', 'upcoming')->count(),
            'finished' => $sortedItems->where('bucket', 'finished')->count(),
            'ready' => $readyItems->count(),
        ];

        $defaultTab = $counts['today'] > 0 ? 'today' : 'all';

        return [
            'periode' => $activePeriode,
            'peserta' => $peserta,
            'sesi' => $sesi,
            'items' => $sortedItems,
            'ready_items' => $readyItems,
            'next_upcoming_item' => $nextUpcomingItem,
            'grouped_by_date' => $groupedByDate,
            'counts' => $counts,
            'default_tab' => $defaultTab,
        ];
    }

    private function matchesStudentTarget(Student $student, ?UjianJadwal $ujianJadwal, ?CbtQuestionBank $bank): bool
    {
        if ($ujianJadwal) {
            if ($ujianJadwal->school_class_id !== null) {
                return (int) $student->school_class_id === (int) $ujianJadwal->school_class_id;
            }

            $studentLevel = ClassLabelResolver::levelFromName((string) ($student->schoolClass?->name ?? ''))
                ?? TingkatParser::parseSingle((string) ($student->schoolClass?->level ?? ''));

            return $studentLevel !== null && in_array($studentLevel, $ujianJadwal->getTargetLevels(), true);
        }

        $targetClassIds = array_map('intval', $bank?->target_class_ids ?? []);

        return empty($targetClassIds) || in_array((int) $student->school_class_id, $targetClassIds, true);
    }

    private function matchesReligionFilter(Student $student, ?CbtQuestionBank $bank): bool
    {
        if (! $bank) {
            return true;
        }

        $religionFilter = mb_strtolower(trim((string) ($bank->religion_filter ?? '')));
        if (in_array($religionFilter, ['', '-', '0', 'umum', 'semua'], true)) {
            return true;
        }

        $studentReligion = mb_strtolower(trim((string) ($student->religion ?? '')));

        return $studentReligion !== '' && $studentReligion === $religionFilter;
    }

    private function resolveBucket(string $stateCode, string $dateKey, string $todayKey): string
    {
        if ($stateCode === self::STATE_FINISHED) {
            return 'finished';
        }

        if ($dateKey === $todayKey || in_array($stateCode, [self::STATE_START, self::STATE_RESUME], true)) {
            return 'today';
        }

        if ($stateCode === self::STATE_ENDED || $dateKey < $todayKey) {
            return 'finished';
        }

        return 'upcoming';
    }

    private function resolvePriorityRank(string $stateCode): int
    {
        return match ($stateCode) {
            self::STATE_RESUME => 1,
            self::STATE_START => 2,
            self::STATE_WAITING, self::STATE_SESSION_NOT_STARTED => 3,
            self::STATE_NOT_STARTED, self::STATE_PREPARATION, self::STATE_INACTIVE => 4,
            self::STATE_NOT_ELIGIBLE, self::STATE_SESSION_ENDED, self::STATE_ENDED => 5,
            self::STATE_FINISHED => 6,
            default => 7,
        };
    }
}
