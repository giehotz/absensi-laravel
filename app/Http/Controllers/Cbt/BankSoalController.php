<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\ImportPreviewRequest;
use App\Http\Requests\Cbt\StoreBankSoalRequest;
use App\Http\Requests\Cbt\UpdateBankSoalRequest;
use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\Ujian\UjianJenis;
use App\Models\Ujian\UjianPeriode;
use App\Models\User;
use App\Services\Cbt\QuestionBankService;
use App\Services\Cbt\QuestionImportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BankSoalController extends Controller
{
    public function __construct(
        private readonly QuestionBankService $service,
        private readonly QuestionImportService $importService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CbtQuestionBank::class);

        $user = $request->user();
        $academicYearId = $request->integer('academic_year_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;
        $search = trim((string) $request->input('search', ''));

        $query = CbtQuestionBank::query()
            ->with(['academicYear', 'ujianJenis', 'subject', 'teacher.user'])
            ->when($this->isLimitedTeacher($user), fn (Builder $query) => $query->where('teacher_id', $user?->teacher?->id))
            ->when($academicYearId, fn (Builder $query) => $query->where('academic_year_id', $academicYearId))
            ->when($subjectId, fn (Builder $query) => $query->where('subject_id', $subjectId))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('bank_code', 'like', "%{$search}%")
                        ->orWhereHas('subject', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('teacher.user', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id');

        $banks = $query->paginate(15)->withQueryString();
        $targetClassIds = $banks->getCollection()
            ->pluck('target_class_ids')
            ->flatten()
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $classMap = $targetClassIds->isNotEmpty()
            ? SchoolClass::query()->whereIn('id', $targetClassIds)->ordered()->pluck('name', 'id')
            : collect();

        return view('cbt.bank-soal.index', [
            'banks' => $banks,
            'classMap' => $classMap,
            'academicYears' => AcademicYear::orderByDesc('start_date')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'jenisList' => UjianJenis::active()->orderBy('kode_jenis')->get(),
            'filters' => [
                'academic_year_id' => $academicYearId,
                'subject_id' => $subjectId,
                'search' => $search,
            ],
            'canCreate' => $user?->can('create', CbtQuestionBank::class) ?? false,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', CbtQuestionBank::class);

        return view('cbt.bank-soal.create', [
            'bank' => null,
            ...$this->formOptions($request->user()),
        ]);
    }

    public function store(StoreBankSoalRequest $request): RedirectResponse
    {
        $bank = $this->service->create($request->validated(), $request->user());

        return redirect()
            ->route('cbt.manage.bank-soal.show', $bank)
            ->with('success', "Bank soal {$bank->bank_code} berhasil dibuat. Silakan tambahkan butir soal.");
    }

    public function show(CbtQuestionBank $bank): View
    {
        Gate::authorize('view', $bank);

        $bank->load([
            'academicYear',
            'ujianJenis',
            'subject',
            'teacher.user',
            'questions' => fn ($query) => $query->orderBy('question_type')->orderBy('question_number'),
        ]);

        $targetClasses = SchoolClass::whereIn('id', $bank->target_class_ids ?? [])
            ->ordered()
            ->get();

        $typeStats = [];

        foreach (QuestionBankService::TYPE_FIELDS as $definition) {
            $field = $definition['field'];
            $typeStats[] = [
                'type' => $definition['type'],
                'field' => $field,
                'label' => $definition['label'],
                'total' => (int) $bank->{"{$field}_total"},
                'displayed' => $bank->questions->where('question_type', $definition['type'])->where('is_displayed', true)->count(),
                'quota' => (int) $bank->{"{$field}_display"},
                'weight' => (float) $bank->{"{$field}_weight"},
            ];
        }

        return view('cbt.bank-soal.show', [
            'bank' => $bank,
            'targetClasses' => $targetClasses,
            'typeStats' => $typeStats,
            'requirements' => $this->service->requirementErrors($bank),
            'questionsData' => $bank->questions->map(fn ($question) => [
                'id' => $question->id,
                'type' => $question->question_type,
                'number' => $question->question_number,
                'question_html' => $question->question_html,
                'options' => $question->options,
                'answer_key' => $question->answer_key,
                'difficulty' => $question->difficulty,
                'timer_enabled' => $question->timer_enabled,
                'timer_minutes' => $question->timer_minutes,
                'is_displayed' => $question->is_displayed,
                'attachments' => $question->attachments ?? [],
                'update_url' => route('cbt.manage.bank-soal.questions.update', [$bank, $question]),
                'delete_url' => route('cbt.manage.bank-soal.questions.destroy', [$bank, $question]),
            ])->values(),
        ]);
    }

    public function edit(Request $request, CbtQuestionBank $bank): View
    {
        Gate::authorize('update', $bank);

        return view('cbt.bank-soal.edit', [
            'bank' => $bank,
            ...$this->formOptions($request->user()),
        ]);
    }

    public function update(UpdateBankSoalRequest $request, CbtQuestionBank $bank): RedirectResponse
    {
        $this->service->update($bank, $request->validated(), $request->user());

        return redirect()
            ->route('cbt.manage.bank-soal.show', $bank)
            ->with('success', 'Pengaturan bank soal berhasil diperbarui.');
    }

    public function destroy(CbtQuestionBank $bank): RedirectResponse
    {
        Gate::authorize('delete', $bank);

        $this->service->deleteBank($bank);

        return redirect()
            ->route('cbt.manage.bank-soal.index')
            ->with('success', 'Bank soal beserta media terkait berhasil dihapus.');
    }

    public function publish(CbtQuestionBank $bank): RedirectResponse
    {
        Gate::authorize('update', $bank);

        try {
            $this->service->publish($bank);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', 'Bank soal berhasil dipublikasikan dan siap digunakan pada jadwal CBT.');
    }

    public function downloadTemplate(CbtQuestionBank $bank): StreamedResponse
    {
        Gate::authorize('view', $bank);

        return $this->importService->downloadTemplate();
    }

    public function downloadWordTemplate(Request $request, CbtQuestionBank $bank): BinaryFileResponse
    {
        Gate::authorize('view', $bank);

        $variant = $request->query('variant', 'lengkap');
        $fileName = $variant === 'klasik' ? 'format_soal.docx' : 'format_soal_akm.docx';
        $path = public_path("vendor/cbt/templates/{$fileName}");

        abort_unless(is_file($path), 404);

        $downloadName = $variant === 'klasik'
            ? "Template Soal Word PG-Esai ({$bank->bank_code}).docx"
            : "Template Soal Word 5 Tipe ({$bank->bank_code}).docx";

        return response()->download($path, $downloadName);
    }

    public function importForm(CbtQuestionBank $bank): View
    {
        Gate::authorize('update', $bank);

        return view('cbt.bank-soal.import', [
            'bank' => $bank,
            'preview' => $this->importService->getPreview($bank, request()->user()),
        ]);
    }

    public function importPreview(ImportPreviewRequest $request, CbtQuestionBank $bank): RedirectResponse
    {
        try {
            if ($request->hasFile('file')) {
                $preview = $this->importService->previewFromSpreadsheet($request->file('file'), $bank, $request->user());
            } else {
                $preview = $this->importService->previewFromDocumentHtml((string) $request->input('document_html'), $bank, $request->user());
            }
        } catch (Throwable $exception) {
            return back()->with('error', 'Gagal memproses berkas import: '.$exception->getMessage());
        }

        $hasErrors = ($preview['errors'] ?? []) !== []
            || collect($preview['rows'] ?? [])->contains(fn (array $row) => ($row['errors'] ?? []) !== []);

        return redirect()
            ->route('cbt.manage.bank-soal.import', $bank)
            ->with($hasErrors ? 'error' : 'success', $hasErrors
                ? 'Pratinjau selesai, tetapi masih ada baris yang perlu diperbaiki sebelum dipublikasikan.'
                : 'Pratinjau import berhasil. Periksa data lalu klik Publikasikan Soal.');
    }

    public function importPublish(CbtQuestionBank $bank): RedirectResponse
    {
        Gate::authorize('update', $bank);

        try {
            $count = $this->importService->publish($bank, request()->user());
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return redirect()
            ->route('cbt.manage.bank-soal.show', $bank)
            ->with('success', "{$count} butir soal berhasil diimpor ke bank soal.");
    }

    public function importCancel(CbtQuestionBank $bank): RedirectResponse
    {
        Gate::authorize('update', $bank);

        $this->importService->forgetPreview($bank, request()->user());

        return redirect()
            ->route('cbt.manage.bank-soal.import', $bank)
            ->with('success', 'Sesi pratinjau import dibatalkan dan berkas sementara dibersihkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user): array
    {
        $activeYear = AcademicYear::activeSemester();
        $settingLevel = Str::upper((string) AttendanceSetting::first()?->level);
        $level = in_array($settingLevel, QuestionBankService::LEVELS, true) ? $settingLevel : 'MI';

        $gradeLevels = match ($level) {
            'MTS', 'SMP' => ['7', '8', '9'],
            'MA', 'SMA', 'SMK' => ['10', '11', '12'],
            default => ['1', '2', '3', '4', '5', '6'],
        };

        $activePeriode = UjianPeriode::query()->where('is_active', true)->first();
        $defaultJenisId = $activePeriode?->ujian_jenis_id;

        $classes = SchoolClass::currentAcademicYear()->ordered()->get(['id', 'name', 'level']);
        $classIds = $classes->pluck('id')->all();

        $subjects = $user->isGuru() && ! $user->isPanitiaUjian() && $user->teacher?->hasTeachingRestrictions()
            ? $user->teacher->assignedSubjects()->orderBy('name')->get()
            : Subject::orderBy('name')->get();

        $canSelectTeacher = $user->isAdmin() || $user->isPanitiaUjian();

        $teachers = $canSelectTeacher
            ? Teacher::query()
                ->with('user')
                ->where('staff_type', Teacher::STAFF_TYPE_GURU)
                ->whereHas('user', fn (Builder $query) => $query->where('is_active', true))
                ->get()
                ->sortBy(fn (Teacher $teacher) => $teacher->user?->name ?? '')
                ->values()
            : collect();

        $teachingMap = $canSelectTeacher && ! empty($classIds)
            ? TeacherAssignment::query()
                ->whereIn('school_class_id', $classIds)
                ->whereHas('teacher.user', fn (Builder $query) => $query->where('is_active', true))
                ->get(['teacher_id', 'subject_id', 'school_class_id'])
                ->map(fn (TeacherAssignment $a): array => [
                    'teacher_id' => (int) $a->teacher_id,
                    'subject_id' => (int) $a->subject_id,
                    'school_class_id' => (int) $a->school_class_id,
                ])
                ->values()
                ->all()
            : [];

        return [
            'activeYear' => $activeYear,
            'activePeriode' => $activePeriode,
            'defaultJenisId' => $defaultJenisId,
            'jenisList' => UjianJenis::active()->orderBy('kode_jenis')->get(),
            'subjects' => $subjects,
            'teachers' => $teachers,
            'teachingMap' => $teachingMap,
            'classes' => $classes,
            'gradeLevels' => $gradeLevels,
            'levels' => QuestionBankService::LEVELS,
            'defaultLevel' => $level,
            'defaultOptionCount' => $this->service->defaultOptionCount($level),
            'canSelectTeacher' => $canSelectTeacher,
        ];
    }

    private function isLimitedTeacher(?User $user): bool
    {
        return $user !== null
            && $user->isGuru()
            && ! $user->isPanitiaUjian()
            && ! $user->isKepala();
    }
}
