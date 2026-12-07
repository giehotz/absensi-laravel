<?php

namespace App\Http\Controllers\Supervisi;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureSupervisiRole;
use App\Http\Requests\Supervisi\StoreSupervisiProgramRequest;
use App\Models\AcademicYear;
use App\Models\Supervisi\SupervisiProgram;
use App\Services\Supervisi\SupervisiProgramService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgramPengawasanController extends Controller
{
    public function __construct(
        private readonly SupervisiProgramService $programService,
    ) {}

    public function index(Request $request): View
    {
        $activeRole = $this->resolveActiveRole($request);
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester() ?? $academicYears->first();
        $selectedYearId = $request->query('academic_year_id', 'all');

        $programs = SupervisiProgram::with(['academicYear', 'creator'])
            ->when($selectedYearId !== 'all' && $selectedYearId !== '', fn ($q) => $q->where('academic_year_id', (int) $selectedYearId))
            ->orderByDesc('id')
            ->get();

        return view('supervisi.program.index', [
            'programs' => $programs,
            'academicYears' => $academicYears,
            'activeYear' => $activeYear,
            'selectedYearId' => $selectedYearId,
            'canManage' => in_array($activeRole, ['admin', 'kepala'], true),
        ]);
    }

    public function create(Request $request): View
    {
        $this->ensureCanManage($request);

        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester() ?? $academicYears->first();
        $template = $this->programService->defaultTemplate($activeYear);

        return view('supervisi.program.form', [
            'program' => new SupervisiProgram($template + ['academic_year_id' => $activeYear?->id]),
            'academicYears' => $academicYears,
            'isEdit' => false,
        ]);
    }

    public function store(StoreSupervisiProgramRequest $request): RedirectResponse
    {
        $this->ensureCanManage($request);

        $data = $this->normalizePayload($request->validated());
        $data['created_by'] = $request->user()?->id;

        $program = SupervisiProgram::create($data);

        return redirect()
            ->route('supervisi.program.index')
            ->with('success', "Program Pengawasan \"{$program->judul}\" berhasil disimpan.");
    }

    public function edit(Request $request, SupervisiProgram $program): View
    {
        $this->ensureCanManage($request);

        return view('supervisi.program.form', [
            'program' => $program,
            'academicYears' => AcademicYear::query()->orderByDesc('start_date')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(StoreSupervisiProgramRequest $request, SupervisiProgram $program): RedirectResponse
    {
        $this->ensureCanManage($request);

        $program->update($this->normalizePayload($request->validated()));

        return redirect()
            ->route('supervisi.program.index')
            ->with('success', "Program Pengawasan \"{$program->judul}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, SupervisiProgram $program): RedirectResponse
    {
        $this->ensureCanManage($request);

        $program->delete();

        return redirect()
            ->route('supervisi.program.index')
            ->with('success', 'Program Pengawasan berhasil dihapus.');
    }

    public function print(SupervisiProgram $program): View
    {
        $payload = $this->programService->buildPrintPayload($program);
        $payload['backUrl'] = route('supervisi.program.index');

        return view('supervisi.pdf.program_pengawasan', $payload);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data): array
    {
        $rows = collect($data['jadwal_rencana'] ?? [])
            ->filter(fn (array $row): bool => trim((string) ($row['tahap'] ?? '')) !== '')
            ->values()
            ->all();

        $data['jadwal_rencana'] = $rows;

        return $data;
    }

    private function resolveActiveRole(Request $request): ?string
    {
        $roles = EnsureSupervisiRole::resolveRoles($request->user());

        return EnsureSupervisiRole::resolveActiveRole($request, $roles);
    }

    private function ensureCanManage(Request $request): void
    {
        $role = $this->resolveActiveRole($request);
        if (! in_array($role, ['admin', 'kepala'], true)) {
            abort(403, 'Hanya Admin atau Kepala Madrasah yang dapat mengelola Program Pengawasan.');
        }
    }
}
