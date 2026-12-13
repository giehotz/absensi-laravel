<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentPackage;
use App\Models\AssessmentScore;
use App\Models\AttendanceSetting;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\Assessment\AssessmentExcelService;
use App\Services\Assessment\CbtAssessmentSyncService;
use App\Services\Grading\ScoreKatrolService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessmentController extends Controller
{
    /**
     * Dapatkan instance Teacher untuk user yang sedang login.
     */
    protected function getTeacher(): Teacher
    {
        $user = Auth::user();

        return $user->teacher ?? Teacher::firstOrCreate(
            ['user_id' => $user->id],
            ['nip' => 'GURU-DEMO', 'phone' => '081234567800']
        );
    }

    /**
     * Menampilkan daftar paket penilaian guru pengampu dan kelas binaan.
     */
    public function index(Request $request, CbtAssessmentSyncService $cbtSyncService): View
    {
        $teacher = $this->getTeacher();
        $classId = $request->input('school_class_id');
        $subjectId = $request->input('subject_id');
        $status = $request->input('status');
        $activeType = $request->input('type', $request->input('tab', 'materi'));
        if (! in_array($activeType, ['materi', 'sts', 'sas'])) {
            $activeType = 'materi';
        }

        $query = AssessmentPackage::with(['schoolClass', 'subject', 'teacher.user', 'academicYear'])
            ->where(function ($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id)
                    ->orWhereHas('schoolClass', function ($sq) use ($teacher) {
                        $sq->where('homeroom_teacher_id', $teacher->id);
                    });
            })
            ->latest();

        if ($activeType === 'materi') {
            $query->materi();
        } elseif ($activeType === 'sts') {
            $query->sts();
        } elseif ($activeType === 'sas') {
            $query->sas();
        }

        if ($classId && $teacher->canAccessClass((int) $classId)) {
            $query->where('school_class_id', $classId);
        } elseif ($classId) {
            $query->whereRaw('1 = 0');
        }

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        if ($status && in_array($status, ['draft', 'locked'])) {
            $query->where('status', $status);
        }

        $packages = $query->paginate(12)->withQueryString();

        // Opsi Filter
        $classes = $teacher->getAccessibleClasses();

        $assignedSubjectIds = $teacher->assignedSubjects()->pluck('subjects.id');
        $packageSubjectIds = AssessmentPackage::where('teacher_id', $teacher->id)->pluck('subject_id');
        $allSubjectIds = $assignedSubjectIds->merge($packageSubjectIds)->unique();

        $subjects = Subject::whereIn('id', $allSubjectIds)
            ->orderBy('name')
            ->get();

        // Tab Counts & KPI Metrics
        $teacherScope = function ($q) use ($teacher) {
            $q->where('teacher_id', $teacher->id)
                ->orWhereHas('schoolClass', function ($sq) use ($teacher) {
                    $sq->where('homeroom_teacher_id', $teacher->id);
                });
        };

        $countMateri = AssessmentPackage::where($teacherScope)->materi()->count();
        $countSts = AssessmentPackage::where($teacherScope)->sts()->count();
        $countSas = AssessmentPackage::where($teacherScope)->sas()->count();

        $totalPackages = AssessmentPackage::where('teacher_id', $teacher->id)->count();
        $draftPackages = AssessmentPackage::where('teacher_id', $teacher->id)->where('status', 'draft')->count();
        $lockedPackages = AssessmentPackage::where('teacher_id', $teacher->id)->where('status', 'locked')->count();
        $homeroomCount = $teacher->homeroomClasses()->count();
        $cbtSyncSources = $cbtSyncService->getSyncableSourcesForTeacher($request->user(), $teacher);

        return view('guru.assessments.index', compact(
            'packages',
            'classes',
            'subjects',
            'teacher',
            'activeType',
            'countMateri',
            'countSts',
            'countSas',
            'totalPackages',
            'draftPackages',
            'lockedPackages',
            'homeroomCount',
            'cbtSyncSources'
        ));
    }

    /**
     * Sinkronkan nilai CBT langsung dari halaman daftar penilaian dengan deteksi jenis otomatis (SAS/STS/Materi).
     */
    public function syncCbt(Request $request, CbtAssessmentSyncService $cbtSyncService): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $validated = $request->validate([
            'source_key' => ['required', 'string'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'sheet_number' => ['nullable', 'integer', 'min:1', 'max:15'],
        ]);

        $schoolClassId = ! empty($validated['school_class_id']) ? (int) $validated['school_class_id'] : null;
        $sheetNumber = ! empty($validated['sheet_number']) ? (int) $validated['sheet_number'] : 1;

        $result = $cbtSyncService->syncFromSource(
            $request->user(),
            $teacher,
            (string) $validated['source_key'],
            $schoolClassId,
            $sheetNumber
        );

        $syncedPackages = $result['synced_packages'];
        $skippedClasses = $result['skipped_locked_classes'];

        if ($syncedPackages->isEmpty()) {
            $skipNote = ! empty($skippedClasses) ? ' (Dilewati: '.implode(', ', $skippedClasses).')' : '';

            return redirect()
                ->route('guru.penilaian.index', ['type' => $result['detected_type']])
                ->with('error', "Tidak ada paket nilai yang dapat disinkronkan{$skipNote}.");
        }

        $message = "Berhasil menyinkronkan {$result['synced_scores']} nilai CBT ke {$syncedPackages->count()} paket {$result['detected_type_label']}.";
        if (! empty($skippedClasses)) {
            $message .= ' Dilewati: '.implode(', ', $skippedClasses).'.';
        }

        if ($schoolClassId !== null && $syncedPackages->count() === 1) {
            return redirect()
                ->route('guru.penilaian.show', $syncedPackages->first())
                ->with('success', $message);
        }

        return redirect()
            ->route('guru.penilaian.index', ['type' => $result['detected_type']])
            ->with('success', $message);
    }

    /**
     * Form pembuatan paket penilaian baru.
     */
    public function create(Request $request): View
    {
        $teacher = $this->getTeacher();
        $activeYear = AcademicYear::activeSemester() ?? AcademicYear::latest('start_date')->first();
        $selectedType = $request->input('type', $request->input('tab', 'materi'));
        if (! in_array($selectedType, ['materi', 'sts', 'sas'])) {
            $selectedType = 'materi';
        }

        // Batasi pilihan sesuai penugasan jika memiliki pembatasan
        if ($teacher->hasTeachingRestrictions()) {
            $classes = $teacher->assignedClasses()->ordered()->get();
            $subjects = $teacher->assignedSubjects()->orderBy('name')->get();
        } else {
            $classes = $teacher->getAccessibleClasses();
            $subjects = Subject::orderBy('name')->get();
        }

        return view('guru.assessments.create', compact('teacher', 'activeYear', 'classes', 'subjects', 'selectedType'));
    }

    /**
     * Simpan paket penilaian baru dan inisialisasi sheet sumatif.
     */
    public function store(Request $request): RedirectResponse
    {
        $teacher = $this->getTeacher();

        $validated = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'in:materi,sts,sas'],
            'kktp_default' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $type = $validated['type'] ?? 'materi';

        // Verifikasi izin mengajar guru & akses kelas
        if (! $teacher->canTeach((int) $validated['subject_id'], (int) $validated['school_class_id']) || ! $teacher->canAccessClass((int) $validated['school_class_id'])) {
            return back()->withInput()->with('error', 'Anda tidak memiliki penugasan atau hak akses untuk kelas tersebut.');
        }

        $activeYear = AcademicYear::activeSemester() ?? AcademicYear::latest('start_date')->first();
        if (! $activeYear) {
            return back()->withInput()->with('error', 'Belum ada Tahun Ajaran aktif di sistem.');
        }

        // Cek duplikasi paket untuk tipe yang sama
        $existing = AssessmentPackage::where('academic_year_id', $activeYear->id)
            ->where('school_class_id', $validated['school_class_id'])
            ->where('subject_id', $validated['subject_id'])
            ->where('type', $type)
            ->first();

        if ($existing) {
            return redirect()->route('guru.penilaian.show', $existing)
                ->with('info', "Paket {$existing->type_label} untuk kelas dan mapel ini sudah ada.");
        }

        $package = AssessmentPackage::create([
            'academic_year_id' => $activeYear->id,
            'school_class_id' => $validated['school_class_id'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $teacher->id,
            'title' => $validated['title'],
            'type' => $type,
            'kktp_default' => $validated['kktp_default'],
            'status' => 'draft',
        ]);

        if ($type === 'materi') {
            // Inisialisasi 15 lembar sumatif (SUM 1 s.d. SUM 15), dengan SUM 1 aktif secara default
            for ($i = 1; $i <= 15; $i++) {
                Assessment::create([
                    'assessment_package_id' => $package->id,
                    'sheet_number' => $i,
                    'sheet_name' => "SUM {$i}",
                    'kktp' => $package->kktp_default,
                    'max_score' => 100,
                    'is_active' => ($i === 1),
                ]);
            }
        } elseif ($type === 'sts') {
            Assessment::create([
                'assessment_package_id' => $package->id,
                'sheet_number' => 1,
                'sheet_name' => 'STS',
                'materi' => 'Asesmen Sumatif Tengah Semester',
                'kktp' => $package->kktp_default,
                'max_score' => 100,
                'is_active' => true,
            ]);
        } elseif ($type === 'sas') {
            Assessment::create([
                'assessment_package_id' => $package->id,
                'sheet_number' => 1,
                'sheet_name' => 'SAS',
                'materi' => 'Asesmen Sumatif Akhir Semester',
                'kktp' => $package->kktp_default,
                'max_score' => 100,
                'is_active' => true,
            ]);
        }

        return redirect()->route('guru.penilaian.show', $package)
            ->with('success', "Paket {$package->type_label} berhasil dibuat!");
    }

    /**
     * Tampilkan detail matriks rekapitulasi penilaian sumatif.
     */
    public function show(Request $request, AssessmentPackage $package): View
    {
        Gate::authorize('view', $package);

        $package->load([
            'schoolClass.students.user',
            'subject',
            'teacher.user',
            'academicYear',
            'assessments.scores',
            'uploadBatches.uploadedByUser',
        ]);

        $students = $package->schoolClass->students->sortBy(function ($s) {
            return $s->user?->name ?? '';
        })->values();

        $assessmentsByNum = $package->assessments->keyBy('sheet_number');
        $activeAssessments = $package->getActiveAssessments();
        $maxActiveSheet = $activeAssessments->max('sheet_number') ?? 1;
        $nextSheetNum = ($package->isMateri() && $maxActiveSheet < 15) ? $maxActiveSheet + 1 : null;

        // Statistik Keseluruhan
        $totalStudents = $students->count();
        $studentAverages = [];
        $studentRawAverages = [];
        $tuntasCount = 0;
        $remedialCount = 0;
        $belumDinilaiCount = 0;
        $hasAnyRawScore = false;
        $hasAnyKatrol = false;

        foreach ($students as $student) {
            $studentScores = [];
            $studentRawScores = [];
            foreach ($activeAssessments as $assessment) {
                $scoreRecord = $assessment->scores->firstWhere('student_id', $student->id);
                if ($scoreRecord?->score !== null) {
                    $studentScores[] = (float) $scoreRecord->score;
                }
                $rawScore = $scoreRecord?->nilai_asli ?? $scoreRecord?->score;
                if ($rawScore !== null) {
                    $studentRawScores[] = (float) $rawScore;
                    if ($scoreRecord?->nilai_asli !== null) {
                        $hasAnyRawScore = true;
                    }
                }
                if ($scoreRecord?->is_katrol) {
                    $hasAnyKatrol = true;
                }
            }

            $studentRawAverages[$student->id] = count($studentRawScores) > 0
                ? round(array_sum($studentRawScores) / count($studentRawScores), 2)
                : null;

            if (count($studentScores) > 0) {
                $avg = round(array_sum($studentScores) / count($studentScores), 2);
                $studentAverages[$student->id] = $avg;
                if ($avg >= $package->kktp_default) {
                    $tuntasCount++;
                } else {
                    $remedialCount++;
                }
            } else {
                $studentAverages[$student->id] = null;
                $belumDinilaiCount++;
            }
        }

        // Rata-rata per Sumatif (hanya sumatif yang aktif): nilai akhir & nilai asli
        $sheetAverages = [];
        $sheetRawAverages = [];
        foreach ($activeAssessments as $asm) {
            $scores = $asm->scores->whereNotNull('score')->pluck('score');
            $sheetAverages[$asm->sheet_number] = $scores->count() > 0 ? round($scores->avg(), 1) : null;

            $rawValues = $asm->scores
                ->map(fn (AssessmentScore $s): ?float => $s->nilai_asli ?? $s->score)
                ->filter(fn (?float $v): bool => $v !== null);
            $sheetRawAverages[$asm->sheet_number] = $rawValues->count() > 0 ? round($rawValues->avg(), 1) : null;
        }

        $katrolledAssessments = $activeAssessments
            ->filter(fn (Assessment $asm): bool => $asm->scores->contains(fn (AssessmentScore $s): bool => (bool) $s->is_katrol && $s->nilai_asli !== null))
            ->values();

        $requestedTab = (string) $request->query('tab', '');
        $initialTab = in_array($requestedTab, ['asli', 'katrol'], true)
            ? $requestedTab
            : ($hasAnyKatrol ? 'katrol' : 'asli');

        $availableCbtRecaps = collect();
        if (! $package->isLocked()) {
            $classStudentIds = $students->pluck('id')->all();
            $availableCbtRecaps = CbtRecap::query()
                ->with('ujianJenis')
                ->where('academic_year_id', $package->academic_year_id)
                ->where('subject_id', $package->subject_id)
                ->when(
                    ! empty($classStudentIds),
                    fn ($q) => $q->whereHas('scores', fn ($sq) => $sq->whereIn('student_id', $classStudentIds)),
                    fn ($q) => $q->whereRaw('1 = 0')
                )
                ->orderByDesc('exam_date')
                ->orderByDesc('id')
                ->get()
                ->filter(fn (CbtRecap $recap): bool => Gate::allows('view', $recap))
                ->values();
        }

        return view('guru.assessments.show', compact(
            'package',
            'students',
            'assessmentsByNum',
            'activeAssessments',
            'nextSheetNum',
            'studentAverages',
            'studentRawAverages',
            'sheetAverages',
            'sheetRawAverages',
            'totalStudents',
            'tuntasCount',
            'remedialCount',
            'belumDinilaiCount',
            'hasAnyRawScore',
            'hasAnyKatrol',
            'katrolledAssessments',
            'initialTab',
            'availableCbtRecaps'
        ));
    }

    /**
     * Tarik nilai final siswa dari arsip rekap CBT yang sudah dikunci ke lembar penilaian sumatif.
     */
    public function importCbt(Request $request, AssessmentPackage $package): RedirectResponse
    {
        Gate::authorize('update', $package);

        abort_if($package->isLocked(), 422, 'Paket penilaian telah dikunci dan tidak dapat menerima impor nilai CBT.');

        $validated = $request->validate([
            'cbt_recap_id' => ['required', 'integer', 'exists:cbt_recaps,id'],
            'assessment_id' => ['required', 'integer', 'exists:assessments,id'],
        ]);

        $cbtRecap = CbtRecap::findOrFail($validated['cbt_recap_id']);
        Gate::authorize('view', $cbtRecap);

        abort_if(
            (int) $cbtRecap->subject_id !== (int) $package->subject_id
                || (int) $cbtRecap->academic_year_id !== (int) $package->academic_year_id,
            422,
            'Arsip rekap CBT tidak cocok dengan mata pelajaran atau tahun ajaran paket penilaian.'
        );

        $assessment = Assessment::where('assessment_package_id', $package->id)
            ->findOrFail($validated['assessment_id']);

        $classStudentIds = $package->schoolClass->students()->pluck('id');
        $recapScores = CbtRecapScore::query()
            ->where('cbt_recap_id', $cbtRecap->id)
            ->whereIn('student_id', $classStudentIds)
            ->get();

        if ($recapScores->isEmpty()) {
            return back()->with('error', 'Tidak ditemukan nilai siswa kelas ini pada arsip rekap CBT yang dipilih.');
        }

        $importedCount = DB::transaction(function () use ($recapScores, $assessment): int {
            $count = 0;

            foreach ($recapScores as $recapScore) {
                $finalScore = round((float) ($recapScore->katrol_score ?? $recapScore->total_score ?? 0), 2);
                $status = AssessmentScore::resolveStatus($finalScore, (float) $assessment->kktp);

                AssessmentScore::updateOrCreate(
                    [
                        'assessment_id' => $assessment->id,
                        'student_id' => $recapScore->student_id,
                    ],
                    [
                        'score' => $finalScore,
                        'nilai_asli' => $finalScore,
                        'is_katrol' => false,
                        'katrol_meta' => null,
                        'status' => $status,
                    ]
                );

                $count++;
            }

            $assessment->update(['is_active' => true]);

            return $count;
        });

        return redirect()
            ->route('guru.penilaian.show', $package)
            ->with('success', "Berhasil menarik {$importedCount} nilai CBT dari '{$cbtRecap->exam_title}' ke {$assessment->sheet_name}.");
    }

    /**
     * Unduh file template Excel 15 sheet.
     */
    public function downloadTemplate(AssessmentPackage $package, AssessmentExcelService $service): StreamedResponse
    {
        Gate::authorize('view', $package);

        return $service->downloadTemplate($package);
    }

    /**
     * Upload dan validasi in-memory file Excel sumatif.
     */
    public function uploadExcel(Request $request, AssessmentPackage $package, AssessmentExcelService $service): RedirectResponse
    {
        Gate::authorize('update', $package);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $file = $request->file('file');
        $result = $service->parseUploadedExcel($file, $package);

        if (! $result['is_valid']) {
            return back()->with('error', $result['error_message'] ?? 'Format file Excel tidak sesuai.');
        }

        session([
            'assessment_preview_'.$package->id => $result['sheets'],
            'assessment_summary_'.$package->id => $result['summary'],
            'assessment_filename_'.$package->id => $file->getClientOriginalName(),
        ]);

        return redirect()->route('guru.penilaian.preview', $package);
    }

    /**
     * Tampilkan halaman pratinjau (preview) data Excel sebelum di-commit.
     */
    public function previewImport(AssessmentPackage $package): View|RedirectResponse
    {
        Gate::authorize('update', $package);

        $sheets = session('assessment_preview_'.$package->id);
        $summary = session('assessment_summary_'.$package->id, []);
        $filename = session('assessment_filename_'.$package->id, 'file.xlsx');

        if (empty($sheets)) {
            return redirect()->route('guru.penilaian.show', $package)
                ->with('error', 'Tidak ada data pratinjau impor yang sedang aktif.');
        }

        return view('guru.assessments.preview', compact('package', 'sheets', 'summary', 'filename'));
    }

    /**
     * Publikasikan / simpan data pratinjau ke database.
     */
    public function publishImport(Request $request, AssessmentPackage $package, AssessmentExcelService $service): RedirectResponse
    {
        Gate::authorize('update', $package);

        $sheets = session('assessment_preview_'.$package->id);
        $filename = session('assessment_filename_'.$package->id, 'upload.xlsx');

        if (empty($sheets)) {
            return redirect()->route('guru.penilaian.show', $package)
                ->with('error', 'Tidak ada data pratinjau yang ditemukan untuk disimpan.');
        }

        $batch = $service->commitImport($package, $sheets, Auth::id(), $filename);

        session()->forget([
            'assessment_preview_'.$package->id,
            'assessment_summary_'.$package->id,
            'assessment_filename_'.$package->id,
        ]);

        $message = "Berhasil mengimpor nilai sumatif! ({$batch->success_rows} nilai siswa tersimpan).";
        if ($batch->failed_rows > 0) {
            $message .= " Terdapat {$batch->failed_rows} baris yang dilewati karena tidak sesuai.";
        }

        return redirect()->route('guru.penilaian.show', $package)->with('success', $message);
    }

    /**
     * Update cepat nilai siswa secara inline via web (tanpa harus upload Excel lagi).
     */
    public function quickUpdateScore(Request $request, AssessmentPackage $package): JsonResponse
    {
        Gate::authorize('update', $package);

        $validated = $request->validate([
            'assessment_id' => ['required', 'exists:assessments,id'],
            'student_id' => ['required', 'exists:students,id'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $assessment = Assessment::where('assessment_package_id', $package->id)
            ->findOrFail($validated['assessment_id']);

        $scoreVal = $validated['score'] !== null ? round((float) $validated['score'], 2) : null;
        $status = AssessmentScore::resolveStatus($scoreVal, (float) $assessment->kktp);

        $record = AssessmentScore::updateOrCreate(
            [
                'assessment_id' => $assessment->id,
                'student_id' => $validated['student_id'],
            ],
            [
                'score' => $scoreVal,
                'nilai_asli' => $scoreVal,
                'is_katrol' => false,
                'katrol_meta' => null,
                'status' => $status,
            ]
        );

        $assessment->update(['is_active' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Nilai berhasil diperbarui.',
            'score' => $record->score,
            'nilai_asli' => $record->nilai_asli,
            'is_katrol' => $record->is_katrol,
            'status' => $record->status,
        ]);
    }

    /**
     * Simulasi dry-run katrol nilai pada salah satu lembar penilaian sebelum diterapkan.
     */
    public function previewKatrol(Request $request, AssessmentPackage $package, ScoreKatrolService $scoreKatrol): JsonResponse
    {
        Gate::authorize('update', $package);

        $validated = $request->validate([
            'assessment_id' => ['required'],
            'method' => ['required', 'in:linear,add,sqrt,floor'],
            'target_min' => ['required_if:method,linear', 'nullable', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['required_if:method,linear', 'nullable', 'numeric', 'gte:target_min', 'max:100'],
            'points' => ['required_if:method,add', 'nullable', 'numeric', 'min:-100', 'max:100'],
            'floor_min' => ['required_if:method,floor', 'nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $package->loadMissing(['schoolClass.students.user', 'assessments.scores']);
        $students = $package->schoolClass->students
            ->sortBy(fn ($s): string => $s->user?->name ?? '')
            ->values();

        $assessmentIdInput = (string) $validated['assessment_id'];
        if ($assessmentIdInput === 'all') {
            $activeAssessments = $package->getActiveAssessments();
            $method = (string) $validated['method'];
            $kkm = (float) $package->kktp_default;

            $studentRawList = [];
            $studentAfterList = [];
            foreach ($students as $st) {
                $studentRawList[$st->id] = [];
                $studentAfterList[$st->id] = [];
            }

            $processedCount = 0;
            $skippedCount = 0;

            foreach ($activeAssessments as $asm) {
                $nonNullScores = $asm->scores->whereNotNull('nilai_asli');
                if ($nonNullScores->isEmpty()) {
                    continue;
                }

                $sheetParams = $validated;
                if ($method === ScoreKatrolService::METHOD_FLOOR) {
                    $sheetParams['actual_min'] = round((float) $nonNullScores->min('nilai_asli'), 2);
                }

                $scoresByStudent = $asm->scores->keyBy('student_id');
                foreach ($students as $st) {
                    $record = $scoresByStudent->get($st->id);
                    if ($record?->nilai_asli === null) {
                        $skippedCount++;

                        continue;
                    }

                    $raw = round((float) $record->nilai_asli, 2);
                    $after = $scoreKatrol->computeByMethod($raw, $method, $sheetParams);
                    $studentRawList[$st->id][] = $raw;
                    $studentAfterList[$st->id][] = $after;
                    $processedCount++;
                }
            }

            $rows = [];
            $beforeSum = 0.0;
            $afterSum = 0.0;
            $beforePass = 0;
            $afterPass = 0;
            $comparedStudents = 0;

            foreach ($students as $st) {
                $raws = $studentRawList[$st->id];
                if (empty($raws)) {
                    continue;
                }

                $afters = $studentAfterList[$st->id];
                $rawAvg = round(array_sum($raws) / count($raws), 2);
                $afterAvg = round(array_sum($afters) / count($afters), 2);

                $beforeSum += $rawAvg;
                $afterSum += $afterAvg;
                $comparedStudents++;

                if ($rawAvg >= $kkm) {
                    $beforePass++;
                }
                if ($afterAvg >= $kkm) {
                    $afterPass++;
                }

                $rows[] = [
                    'student_name' => $st->user?->name ?? '-',
                    'class_name' => $package->schoolClass->name ?? '-',
                    'raw_score' => $rawAvg,
                    'after_score' => $afterAvg,
                    'delta' => round($afterAvg - $rawAvg, 2),
                ];
            }

            return response()->json([
                'ok' => true,
                'assessment_name' => "Semua Lembar Aktif ({$activeAssessments->count()} Sumatif)",
                'preview' => [
                    'count' => $processedCount,
                    'processed_count' => $processedCount,
                    'skipped_count' => $skippedCount,
                    'kkm' => $kkm,
                    'before_avg' => $comparedStudents > 0 ? round($beforeSum / $comparedStudents, 2) : 0.0,
                    'after_avg' => $comparedStudents > 0 ? round($afterSum / $comparedStudents, 2) : 0.0,
                    'before_pass_pct' => $comparedStudents > 0 ? round(($beforePass / $comparedStudents) * 100, 1) : 0.0,
                    'after_pass_pct' => $comparedStudents > 0 ? round(($afterPass / $comparedStudents) * 100, 1) : 0.0,
                    'rows' => $rows,
                ],
            ]);
        }

        abort_unless(ctype_digit($assessmentIdInput), 422, 'Lembar penilaian tidak valid.');
        $assessment = Assessment::where('assessment_package_id', $package->id)
            ->findOrFail((int) $assessmentIdInput);

        $scoresByStudent = AssessmentScore::query()
            ->where('assessment_id', $assessment->id)
            ->get()
            ->keyBy('student_id');

        $entries = $students->map(function ($student) use ($scoresByStudent, $package): array {
            $scoreRecord = $scoresByStudent->get($student->id);

            return [
                'student_name' => $student->user?->name ?? '-',
                'class_name' => $package->schoolClass->name ?? '-',
                'raw_score' => $scoreRecord?->nilai_asli,
            ];
        });

        $preview = $scoreKatrol->simulate(
            $entries,
            $validated['method'],
            $validated,
            (float) ($assessment->kktp ?? $package->kktp_default)
        );

        return response()->json([
            'ok' => true,
            'assessment_name' => $assessment->sheet_name ?: "SUM {$assessment->sheet_number}",
            'preview' => $preview,
        ]);
    }

    /**
     * Terapkan katrol nilai secara atomik berdasarkan nilai_asli pada lembar penilaian terpilih atau semua lembar aktif.
     */
    public function applyKatrol(Request $request, AssessmentPackage $package, ScoreKatrolService $scoreKatrol): RedirectResponse
    {
        Gate::authorize('update', $package);

        $validated = $request->validate([
            'assessment_id' => ['required'],
            'method' => ['required', 'in:linear,add,sqrt,floor'],
            'target_min' => ['required_if:method,linear', 'nullable', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['required_if:method,linear', 'nullable', 'numeric', 'gte:target_min', 'max:100'],
            'points' => ['required_if:method,add', 'nullable', 'numeric', 'min:-100', 'max:100'],
            'floor_min' => ['required_if:method,floor', 'nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $assessmentIdInput = (string) $validated['assessment_id'];
        if ($assessmentIdInput === 'all') {
            $package->loadMissing('assessments');
            $targetAssessments = $package->getActiveAssessments();
        } else {
            abort_unless(ctype_digit($assessmentIdInput), 422, 'Lembar penilaian tidak valid.');
            $targetAssessments = collect([
                Assessment::where('assessment_package_id', $package->id)->findOrFail((int) $assessmentIdInput),
            ]);
        }

        $method = (string) $validated['method'];
        $params = collect($validated)
            ->only(['target_min', 'target_max', 'points', 'floor_min'])
            ->filter(fn ($v): bool => $v !== null && $v !== '')
            ->all();

        $summary = DB::transaction(function () use ($targetAssessments, $method, $params, $scoreKatrol, $request): array {
            $totalUpdated = 0;
            $sheetCount = 0;

            foreach ($targetAssessments as $assessment) {
                $rows = AssessmentScore::query()
                    ->where('assessment_id', $assessment->id)
                    ->whereNotNull('nilai_asli')
                    ->get();

                if ($rows->isEmpty()) {
                    continue;
                }

                $effectiveParams = $params;
                if ($method === ScoreKatrolService::METHOD_FLOOR) {
                    $effectiveParams['actual_min'] = round((float) $rows->min('nilai_asli'), 2);
                }

                $meta = [
                    'method' => $method,
                    'params' => $effectiveParams,
                    'applied_at' => now()->toIso8601String(),
                    'applied_by' => $request->user()?->id,
                ];

                foreach ($rows as $row) {
                    $afterScore = $scoreKatrol->computeByMethod((float) $row->nilai_asli, $method, $effectiveParams);
                    $row->update([
                        'score' => $afterScore,
                        'status' => AssessmentScore::resolveStatus($afterScore, (float) $assessment->kktp),
                        'is_katrol' => true,
                        'katrol_meta' => $meta,
                    ]);
                }

                $assessment->update(['is_active' => true]);
                $totalUpdated += $rows->count();
                $sheetCount++;
            }

            return ['updated' => $totalUpdated, 'sheets' => $sheetCount];
        });

        if ($summary['updated'] === 0) {
            return back()->with('error', 'Belum ada siswa dengan nilai asli pada lembar penilaian ini untuk dikatrol.');
        }

        $targetDesc = $assessmentIdInput === 'all'
            ? "{$summary['sheets']} lembar sumatif aktif"
            : ($targetAssessments->first()->sheet_name ?: "SUM {$targetAssessments->first()->sheet_number}");

        return redirect()
            ->route('guru.penilaian.show', ['package' => $package, 'tab' => 'katrol'])
            ->with('success', "Berhasil menerapkan katrol ({$method}) pada {$summary['updated']} skor di {$targetDesc}. Nilai asli tetap tersimpan.");
    }

    /**
     * Kembalikan score terkatrol ke nilai_asli secara atomik (satu lembar atau semua lembar terkatrol).
     */
    public function resetKatrol(Request $request, AssessmentPackage $package): RedirectResponse
    {
        Gate::authorize('update', $package);

        $validated = $request->validate([
            'assessment_id' => ['required'],
        ]);

        $assessmentIdInput = (string) $validated['assessment_id'];
        if ($assessmentIdInput === 'all') {
            $targetAssessments = $package->assessments()->get();
        } else {
            abort_unless(ctype_digit($assessmentIdInput), 422, 'Lembar penilaian tidak valid.');
            $targetAssessments = collect([
                Assessment::where('assessment_package_id', $package->id)->findOrFail((int) $assessmentIdInput),
            ]);
        }

        $assessmentById = $targetAssessments->keyBy('id');

        $resetCount = DB::transaction(function () use ($assessmentById): int {
            if ($assessmentById->isEmpty()) {
                return 0;
            }

            $rows = AssessmentScore::query()
                ->whereIn('assessment_id', $assessmentById->keys()->all())
                ->where('is_katrol', true)
                ->whereNotNull('nilai_asli')
                ->get();

            foreach ($rows as $row) {
                $rawScore = round((float) $row->nilai_asli, 2);
                $kktp = (float) ($assessmentById->get($row->assessment_id)?->kktp ?? 75);
                $row->update([
                    'score' => $rawScore,
                    'status' => AssessmentScore::resolveStatus($rawScore, $kktp),
                    'is_katrol' => false,
                    'katrol_meta' => null,
                ]);
            }

            return $rows->count();
        });

        $targetDesc = $assessmentIdInput === 'all'
            ? 'semua lembar sumatif'
            : ($targetAssessments->first()->sheet_name ?: "SUM {$targetAssessments->first()->sheet_number}");

        return redirect()
            ->route('guru.penilaian.show', ['package' => $package, 'tab' => 'asli'])
            ->with('success', "Berhasil mengembalikan {$resetCount} nilai di {$targetDesc} ke nilai asli.");
    }

    /**
     * Mengaktifkan lembar sumatif berikutnya secara manual via antarmuka web.
     */
    public function addAssessment(Request $request, AssessmentPackage $package): RedirectResponse
    {
        Gate::authorize('update', $package);

        if ($package->isLocked()) {
            return back()->with('error', 'Paket penilaian telah dikunci.');
        }

        if (! $package->isMateri()) {
            return back()->with('error', 'Paket asesmen ini hanya menggunakan satu lembar evaluasi.');
        }

        $validated = $request->validate([
            'sheet_number' => ['required', 'integer', 'min:1', 'max:15'],
            'materi' => ['nullable', 'string', 'max:255'],
            'kktp' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $assessment = Assessment::firstOrCreate(
            [
                'assessment_package_id' => $package->id,
                'sheet_number' => (int) $validated['sheet_number'],
            ],
            [
                'sheet_name' => "SUM {$validated['sheet_number']}",
                'kktp' => (int) ($validated['kktp'] ?? $package->kktp_default),
                'max_score' => 100,
            ]
        );

        $assessment->update([
            'is_active' => true,
            'materi' => ! empty($validated['materi']) ? $validated['materi'] : $assessment->materi,
            'kktp' => ! empty($validated['kktp']) ? (int) $validated['kktp'] : $assessment->kktp,
        ]);

        return back()->with('success', "Kolom Penilaian Sumatif {$assessment->sheet_number} (SUM {$assessment->sheet_number}) berhasil diaktifkan!");
    }

    /**
     * Kunci paket penilaian (finalisasi).
     */
    public function lock(AssessmentPackage $package): RedirectResponse
    {
        Gate::authorize('lock', $package);

        $package->update([
            'status' => 'locked',
            'locked_at' => now(),
            'locked_by' => Auth::id(),
        ]);

        return back()->with('success', 'Paket Penilaian telah dikunci (Final). Nilai kini resmi dan dapat diakses pada portal Siswa & Orang Tua.');
    }

    /**
     * Ekspor rekapitulasi nilai ke Excel.
     */
    public function exportExcel(AssessmentPackage $package, AssessmentExcelService $service): StreamedResponse
    {
        Gate::authorize('view', $package);

        return $service->exportRecapExcel($package);
    }

    /**
     * Cetak dokumen rekapitulasi nilai resmi ber-Kop Surat (A4 Landscape).
     */
    public function printPdf(AssessmentPackage $package): View
    {
        Gate::authorize('view', $package);

        $package->load([
            'schoolClass.students.user',
            'schoolClass.homeroomTeacher.user',
            'subject',
            'teacher.user',
            'academicYear',
            'assessments.scores',
        ]);

        $students = $package->schoolClass->students->sortBy(function ($s) {
            return $s->user?->name ?? '';
        })->values();

        $assessmentsByNum = $package->assessments->keyBy('sheet_number');
        $activeAssessments = $package->getActiveAssessments();
        $setting = AttendanceSetting::first();

        // Hitung rata-rata
        $studentStats = [];
        foreach ($students as $student) {
            $scores = [];
            $rawScores = [];
            foreach ($activeAssessments as $asm) {
                $record = $asm->scores->firstWhere('student_id', $student->id);
                if ($record?->score !== null) {
                    $scores[] = (float) $record->score;
                }
                $raw = $record?->nilai_asli ?? $record?->score;
                if ($raw !== null) {
                    $rawScores[] = (float) $raw;
                }
            }

            $avg = count($scores) > 0 ? round(array_sum($scores) / count($scores), 1) : null;
            $rawAvg = count($rawScores) > 0 ? round(array_sum($rawScores) / count($rawScores), 1) : null;
            $studentStats[$student->id] = [
                'raw_average' => $rawAvg,
                'average' => $avg,
                'status' => $avg !== null ? ($avg >= $package->kktp_default ? 'Tuntas' : 'Remedial') : '-',
            ];
        }

        return view('reports.assessment-recap-print', compact(
            'package',
            'students',
            'assessmentsByNum',
            'activeAssessments',
            'studentStats',
            'setting'
        ));
    }

    /**
     * Hapus paket penilaian (hanya jika masih berstatus draft).
     */
    public function destroy(AssessmentPackage $package): RedirectResponse
    {
        Gate::authorize('delete', $package);

        $package->delete();

        return redirect()->route('guru.penilaian.index')->with('success', 'Paket Penilaian berhasil dihapus.');
    }
}
