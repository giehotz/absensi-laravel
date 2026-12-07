<?php

namespace App\Http\Controllers\Supervisi\Admin;

use App\Enums\SupervisiStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Supervisi\DeleteSupervisiJadwalRequest;
use App\Http\Requests\Supervisi\GenerateJadwalRequest;
use App\Http\Requests\Supervisi\StoreJadwalRequest;
use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Supervisi\SupervisiJadwal;
use App\Models\Supervisi\SupervisiJenisPenilaian;
use App\Models\Supervisi\SupervisiSupervisor;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Services\Supervisi\SupervisiCycleGuardService;
use App\Services\Supervisi\SupervisiJadwalGeneratorService;
use App\Services\Supervisi\SupervisiScoringService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class JadwalController extends Controller
{
    private const HARI_MAP = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function __construct(
        private readonly SupervisiJadwalGeneratorService $generatorService,
    ) {}

    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester();
        $selectedYearId = $request->query('academic_year_id');
        if ($selectedYearId === null) {
            $selectedYearId = $activeYear?->id ? (string) $activeYear->id : 'all';
        }

        $jadwals = SupervisiJadwal::with([
            'academicYear',
            'teacher.user',
            'supervisorTeacher.user',
            'supervisorUser',
            'schoolClass',
            'subject',
            'indikatorPmm',
            'signatures',
        ])
            ->withCount('hasils')
            ->when($selectedYearId !== 'all' && $selectedYearId !== '', fn ($q) => $q->where('academic_year_id', (int) $selectedYearId))
            ->when($request->filled('status') && $request->query('status') !== 'all', fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('tanggal')
            ->get();

        $deleteConfirmToken = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $request->session()->put('supervisi_admin_delete_token', $deleteConfirmToken);

        $lockedJadwalIds = $jadwals
            ->filter(fn (SupervisiJadwal $j): bool => $j->signatures->where('dokumen_type', 'supervisi')->isNotEmpty())
            ->pluck('id')
            ->all();

        return view('supervisi.admin.jadwal.index', compact(
            'jadwals',
            'academicYears',
            'selectedYearId',
            'activeYear',
            'deleteConfirmToken',
            'lockedJadwalIds'
        ));
    }

    public function create(): View
    {
        return view('supervisi.admin.jadwal.form', $this->formOptions());
    }

    public function store(StoreJadwalRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $dayIso = Carbon::parse($data['tanggal'])->dayOfWeekIso;

        SupervisiJadwal::create([
            ...$data,
            'hari' => self::HARI_MAP[$dayIso] ?? 'Senin',
            'status' => SupervisiStatus::Terjadwal->value,
        ]);

        return redirect()->route('supervisi.admin.jadwal.index')
            ->with('success', 'Jadwal supervisi berhasil ditambahkan.');
    }

    public function edit(SupervisiJadwal $jadwal): View
    {
        return view('supervisi.admin.jadwal.form', [
            ...$this->formOptions(),
            'jadwal' => $jadwal,
        ]);
    }

    public function update(StoreJadwalRequest $request, SupervisiJadwal $jadwal): RedirectResponse
    {
        $data = $request->validated();
        $dayIso = Carbon::parse($data['tanggal'])->dayOfWeekIso;

        $jadwal->update([
            ...$data,
            'hari' => self::HARI_MAP[$dayIso] ?? $jadwal->hari,
        ]);

        return redirect()->route('supervisi.admin.jadwal.index')
            ->with('success', 'Jadwal supervisi berhasil diperbarui.');
    }

    public function destroy(DeleteSupervisiJadwalRequest $request, SupervisiJadwal $jadwal): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $result = $this->deleteJadwalsWithAssets([$jadwal->id]);
        $request->session()->forget('supervisi_admin_delete_token');

        $message = $result['with_results'] > 0
            ? 'Jadwal supervisi beserta data hasil penilaian terkait berhasil dihapus permanen.'
            : 'Jadwal supervisi berhasil dihapus.';

        return redirect()->route('supervisi.admin.jadwal.index')
            ->with('success', $message);
    }

    public function bulkDestroy(DeleteSupervisiJadwalRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $ids = array_values(array_unique(array_map('intval', (array) $request->validated('selected_ids', []))));
        if (empty($ids)) {
            return redirect()->route('supervisi.admin.jadwal.index')
                ->with('error', 'Pilih minimal satu jadwal yang ingin dihapus.');
        }

        $result = $this->deleteJadwalsWithAssets($ids);
        $request->session()->forget('supervisi_admin_delete_token');

        $msg = $result['with_results'] > 0
            ? "Berhasil menghapus permanen {$result['deleted']} jadwal supervisi ({$result['with_results']} di antaranya beserta hasil penilaian terkait)."
            : "Berhasil menghapus {$result['deleted']} jadwal supervisi.";

        return redirect()->route('supervisi.admin.jadwal.index')->with('success', $msg);
    }

    /**
     * Hapus jadwal beserta seluruh relasi dan file unggahan fisiknya.
     *
     * @param  array<int, int>  $ids
     * @return array{deleted: int, with_results: int}
     */
    private function deleteJadwalsWithAssets(array $ids): array
    {
        $jadwals = SupervisiJadwal::with(['dokumenAjars', 'fotoBuktis'])
            ->withCount('hasils')
            ->whereIn('id', $ids)
            ->get();

        $filePaths = [];
        foreach ($jadwals as $jadwal) {
            foreach ($jadwal->dokumenAjars as $dok) {
                if ($dok->file_path) {
                    $filePaths[] = $dok->file_path;
                }
            }
            foreach ($jadwal->fotoBuktis as $foto) {
                if ($foto->file_path) {
                    $filePaths[] = $foto->file_path;
                }
            }
        }

        DB::transaction(function () use ($ids): void {
            SupervisiJadwal::whereIn('id', $ids)->delete();
        });

        foreach (array_unique($filePaths) as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        return [
            'deleted' => $jadwals->count(),
            'with_results' => $jadwals->filter(fn (SupervisiJadwal $j): bool => $j->hasils_count > 0)->count(),
        ];
    }

    public function generateForm(): View
    {
        SupervisiSupervisor::ensureHeadmastersSynced();

        $activeYear = AcademicYear::activeSemester() ?? AcademicYear::query()->latest('id')->first();
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();

        $supervisors = SupervisiSupervisor::with('teacher.user')
            ->active()
            ->get();

        $scheduledTeacherIds = $activeYear
            ? SupervisiJadwal::where('academic_year_id', $activeYear->id)->pluck('teacher_id')->unique()->all()
            : [];

        $teachers = Teacher::with('user')
            ->excludeKepala()
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy(fn (Teacher $t) => $t->user?->name ?? '')
            ->values();

        $pmmIndikators = SupervisiJenisPenilaian::query()
            ->byKategori(SupervisiJenisPenilaian::KATEGORI_OBSERVASI_PMM)
            ->active()
            ->orderBy('id')
            ->get();

        return view('supervisi.admin.jadwal.generate', compact(
            'activeYear',
            'academicYears',
            'supervisors',
            'teachers',
            'scheduledTeacherIds',
            'pmmIndikators'
        ));
    }

    public function generatePreview(GenerateJadwalRequest $request): View
    {
        $result = $this->generatorService->preview($request->validated());
        $academicYear = AcademicYear::findOrFail($request->integer('academic_year_id'));

        $classes = SchoolClass::query()
            ->where('academic_year_id', $academicYear->id)
            ->ordered()
            ->get();

        $supervisors = SupervisiSupervisor::with('teacher.user')->active()->get();

        return view('supervisi.admin.jadwal.generate_preview', [
            'academicYear' => $academicYear,
            'generatedJadwals' => $result['generated'],
            'unscheduledTeachers' => $result['unscheduled_teachers'],
            'workingDaysCount' => $result['working_days_count'],
            'classes' => $classes,
            'supervisors' => $supervisors,
        ]);
    }

    public function generateStore(Request $request): RedirectResponse
    {
        $items = json_decode((string) $request->input('jadwals_json'), true);
        if (! is_array($items) || empty($items)) {
            return redirect()->route('supervisi.admin.jadwal.generate')
                ->with('error', 'Data pratinjau jadwal tidak valid atau kosong.');
        }

        try {
            $count = $this->generatorService->storeBatch(
                $items,
                (array) $request->input('overrides', []),
                (array) $request->input('exclude_indices', [])
            );
        } catch (\DomainException $e) {
            return redirect()->route('supervisi.admin.jadwal.generate')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('supervisi.admin.jadwal.index')
            ->with('success', "Berhasil menyimpan {$count} jadwal supervisi otomatis.");
    }

    public function print(Request $request): View
    {
        $activeYear = AcademicYear::activeSemester();
        $selectedYearId = $request->query('academic_year_id', $activeYear?->id ? (string) $activeYear->id : 'all');

        $jadwals = SupervisiJadwal::with(['academicYear', 'teacher.user', 'supervisorTeacher.user', 'supervisorUser', 'schoolClass', 'subject'])
            ->when($selectedYearId !== 'all' && $selectedYearId !== '', fn ($q) => $q->where('academic_year_id', (int) $selectedYearId))
            ->when($request->filled('status') && $request->query('status') !== 'all', fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('tanggal')
            ->get();

        $setting = AttendanceSetting::query()->with('headmasterTeacher.user')->first();

        return view('supervisi.pdf.jadwal', [
            'jadwals' => $jadwals,
            'setting' => $setting,
            'backUrl' => route('supervisi.admin.jadwal.index'),
        ]);
    }

    public function teacherTeachingOptions(Request $request, Teacher $teacher): JsonResponse
    {
        $academicYearId = $request->integer('academic_year_id');

        $schedules = Schedule::with(['schoolClass', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->when(
                $academicYearId > 0,
                fn ($q) => $q->whereHas('schoolClass', fn ($cq) => $cq->where('academic_year_id', $academicYearId))
            )
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->map(fn (Schedule $s): array => [
                'school_class_id' => $s->school_class_id,
                'kelas' => $s->schoolClass?->name ?? '-',
                'subject_id' => $s->subject_id,
                'mapel' => $s->subject?->name ?? '-',
                'hari' => SupervisiJadwalGeneratorService::HARI_INDONESIA[$s->day_of_week] ?? '-',
                'jam_mulai' => substr((string) $s->start_time, 0, 5),
                'jam_selesai' => substr((string) $s->end_time, 0, 5),
            ])
            ->values();

        $assignments = TeacherAssignment::with(['schoolClass', 'subject'])
            ->where('teacher_id', $teacher->id)
            ->when(
                $academicYearId > 0,
                fn ($q) => $q->whereHas('schoolClass', fn ($cq) => $cq->where('academic_year_id', $academicYearId))
            )
            ->get()
            ->map(fn (TeacherAssignment $a): array => [
                'school_class_id' => $a->school_class_id,
                'kelas' => $a->schoolClass?->name ?? '-',
                'subject_id' => $a->subject_id,
                'mapel' => $a->subject?->name ?? '-',
                'is_wali_kelas' => (int) $a->schoolClass?->homeroom_teacher_id === (int) $teacher->id,
            ])
            ->values();

        $firstOption = $schedules->first() ?? $assignments->first();

        return response()->json([
            'has_schedules' => $schedules->isNotEmpty(),
            'schedules' => $schedules,
            'assignments' => $assignments,
            'default_class_id' => $firstOption['school_class_id'] ?? null,
            'default_subject_id' => $firstOption['subject_id'] ?? null,
        ]);
    }

    public function generateScores(
        Request $request,
        SupervisiScoringService $scoring,
        SupervisiCycleGuardService $guard
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'targets' => ['required', 'array'],
            'targets.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'mark_completed' => ['nullable', 'boolean'],
        ]);

        $targets = collect($validated['targets'])
            ->filter(fn (mixed $value): bool => $value !== null && $value !== '')
            ->mapWithKeys(fn (mixed $value, mixed $jadwalId): array => [(int) $jadwalId => (float) $value]);

        if ($targets->isEmpty()) {
            $errorMsg = 'Isi minimal satu target nilai guru sebelum melakukan generate.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $errorMsg], 422)
                : back()->with('error', $errorMsg);
        }

        $jenisList = SupervisiJenisPenilaian::query()
            ->with('aspekPenilaians')
            ->active()
            ->orderBy('id')
            ->get();

        if ($jenisList->every(fn (SupervisiJenisPenilaian $jenis): bool => $jenis->aspekPenilaians->isEmpty())) {
            $errorMsg = 'Belum ada aspek penilaian aktif pada instrumen supervisi.';

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $errorMsg], 422)
                : back()->with('error', $errorMsg);
        }

        $jadwals = SupervisiJadwal::with(['signatures', 'teacher.user'])
            ->whereIn('id', $targets->keys()->all())
            ->get()
            ->keyBy('id');

        $markCompleted = $request->boolean('mark_completed');
        $generatedCount = 0;
        $skippedLockedCount = 0;
        $logs = [];

        DB::transaction(function () use ($targets, $jadwals, $jenisList, $scoring, $guard, $markCompleted, &$generatedCount, &$skippedLockedCount, &$logs): void {
            foreach ($targets as $jadwalId => $targetScore) {
                /** @var SupervisiJadwal|null $jadwal */
                $jadwal = $jadwals->get($jadwalId);
                if (! $jadwal) {
                    continue;
                }

                $teacherName = $jadwal->teacher?->user?->name ?? "Jadwal #{$jadwal->id}";

                if ($guard->isLocked($jadwal)) {
                    $skippedLockedCount++;
                    $logs[] = [
                        'jadwal_id' => $jadwal->id,
                        'teacher' => $teacherName,
                        'status' => 'skipped_locked',
                        'message' => "{$teacherName}: dilewati (terkunci tanda tangan).",
                    ];

                    continue;
                }

                $summary = $scoring->generateRandomScoresForJadwal($jadwal, $targetScore, $jenisList);

                if ($markCompleted && $jadwal->status !== SupervisiStatus::Selesai->value) {
                    $jadwal->update(['status' => SupervisiStatus::Selesai->value]);
                }

                $generatedCount++;
                $logs[] = [
                    'jadwal_id' => $jadwal->id,
                    'teacher' => $teacherName,
                    'status' => 'generated',
                    'nilai_akhir' => $summary['nilai_akhir'],
                    'notes_generated' => $summary['notes_generated'],
                    'instruments_count' => $summary['instruments_count'],
                    'message' => "{$teacherName}: {$summary['instruments_count']} instrumen & {$summary['notes_generated']} catatan terisi (Nilai akhir: {$summary['nilai_akhir']}).",
                ];
            }
        });

        $message = "Penilaian acak berhasil digenerate untuk {$generatedCount} jadwal guru.";
        if ($skippedLockedCount > 0) {
            $message .= " ({$skippedLockedCount} jadwal terkunci tanda tangan dilewati.)";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'generated' => $generatedCount,
                'skipped_locked' => $skippedLockedCount,
                'logs' => $logs,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function cancelGeneratedScores(
        Request $request,
        SupervisiScoringService $scoring,
        SupervisiCycleGuardService $guard
    ): JsonResponse|RedirectResponse {
        $validated = $request->validate([
            'jadwal_ids' => ['nullable', 'array'],
            'jadwal_ids.*' => ['integer'],
            'academic_year_id' => ['nullable', 'string'],
        ]);

        $jadwalIds = collect($validated['jadwal_ids'] ?? [])->filter()->map(fn ($id): int => (int) $id)->values();
        $academicYearId = $validated['academic_year_id'] ?? null;

        $jadwals = SupervisiJadwal::with(['signatures', 'teacher.user'])
            ->where('is_auto_generated', true)
            ->when($jadwalIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $jadwalIds->all()))
            ->when(
                $jadwalIds->isEmpty() && $academicYearId !== null && $academicYearId !== '' && $academicYearId !== 'all',
                fn ($q) => $q->where('academic_year_id', (int) $academicYearId)
            )
            ->get();

        $clearedCount = 0;
        $skippedLockedCount = 0;
        $logs = [];

        DB::transaction(function () use ($jadwals, $scoring, $guard, &$clearedCount, &$skippedLockedCount, &$logs): void {
            foreach ($jadwals as $jadwal) {
                $teacherName = $jadwal->teacher?->user?->name ?? "Jadwal #{$jadwal->id}";

                if ($guard->isLocked($jadwal)) {
                    $skippedLockedCount++;
                    $logs[] = [
                        'jadwal_id' => $jadwal->id,
                        'teacher' => $teacherName,
                        'status' => 'skipped_locked',
                        'message' => "{$teacherName}: tidak dikosongkan (terkunci tanda tangan).",
                    ];

                    continue;
                }

                if ($scoring->clearAutoGeneratedScoresForJadwal($jadwal)) {
                    $clearedCount++;
                    $logs[] = [
                        'jadwal_id' => $jadwal->id,
                        'teacher' => $teacherName,
                        'status' => 'cleared',
                        'message' => "{$teacherName}: nilai & catatan hasil generate berhasil dikosongkan.",
                    ];
                }
            }
        });

        $message = $clearedCount > 0
            ? "Generate dibatalkan: {$clearedCount} jadwal guru berhasil dikosongkan."
            : 'Tidak ada nilai hasil generate acak yang perlu dikosongkan.';

        if ($skippedLockedCount > 0) {
            $message .= " ({$skippedLockedCount} jadwal terkunci tanda tangan dilewati.)";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'cleared' => $clearedCount,
                'skipped_locked' => $skippedLockedCount,
                'logs' => $logs,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        SupervisiSupervisor::ensureHeadmastersSynced();

        $activeYear = AcademicYear::activeSemester();
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $teachers = Teacher::with('user')->excludeKepala()->get()->sortBy(fn (Teacher $t) => $t->user?->name ?? '')->values();
        $supervisors = SupervisiSupervisor::with('teacher.user')->active()->get();
        $classes = SchoolClass::query()->when($activeYear, fn ($q) => $q->where('academic_year_id', $activeYear->id))->ordered()->get();
        if ($classes->isEmpty()) {
            $classes = SchoolClass::query()->ordered()->get();
        }
        $subjects = Subject::query()->orderBy('name')->get();
        $pmmIndikators = SupervisiJenisPenilaian::byKategori(SupervisiJenisPenilaian::KATEGORI_OBSERVASI_PMM)->active()->orderBy('id')->get();

        return compact('activeYear', 'academicYears', 'teachers', 'supervisors', 'classes', 'subjects', 'pmmIndikators');
    }
}
