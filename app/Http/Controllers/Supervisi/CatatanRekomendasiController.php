<?php

namespace App\Http\Controllers\Supervisi;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureSupervisiRole;
use App\Models\AcademicYear;
use App\Models\Teacher;
use App\Services\Supervisi\SupervisiRekomendasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CatatanRekomendasiController extends Controller
{
    public function __construct(
        private readonly SupervisiRekomendasiService $rekomendasiService,
    ) {}

    public function index(Request $request): View
    {
        [$year, $academicYears, $selectedYearId, $supervisorFilter] = $this->resolveFilters($request);
        $ketercapaian = $request->query('ketercapaian');
        $search = $request->query('q');

        $rows = $this->rekomendasiService->listRecommendations(
            $year,
            $supervisorFilter,
            is_string($ketercapaian) && $ketercapaian !== '' ? $ketercapaian : null,
            is_string($search) ? $search : null
        );

        return view('supervisi.rekomendasi.index', [
            'rows' => $rows,
            'academicYears' => $academicYears,
            'selectedYearId' => $selectedYearId,
            'ketercapaian' => $ketercapaian,
            'search' => $search,
            'isSupervisorScoped' => $supervisorFilter !== null,
        ]);
    }

    public function print(Request $request): View
    {
        [$year, , , $supervisorFilter] = $this->resolveFilters($request);
        $ketercapaian = $request->query('ketercapaian');
        $search = $request->query('q');

        $payload = $this->rekomendasiService->buildPrintPayload(
            $year,
            $supervisorFilter,
            is_string($ketercapaian) && $ketercapaian !== '' ? $ketercapaian : null,
            is_string($search) ? $search : null
        );
        $payload['backUrl'] = route('supervisi.rekomendasi.index', $request->only(['academic_year_id', 'ketercapaian', 'q']));

        return view('supervisi.pdf.catatan_rekomendasi', $payload);
    }

    /**
     * @return array{0: ?AcademicYear, 1: Collection<int, AcademicYear>, 2: string, 3: ?Teacher}
     */
    private function resolveFilters(Request $request): array
    {
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester() ?? $academicYears->first();
        $selectedYearId = (string) $request->query('academic_year_id', $activeYear?->id ?? 'all');

        $year = $selectedYearId !== 'all' && $selectedYearId !== ''
            ? $academicYears->firstWhere('id', (int) $selectedYearId)
            : null;

        $roles = EnsureSupervisiRole::resolveRoles($request->user());
        $activeRole = EnsureSupervisiRole::resolveActiveRole($request, $roles);

        $supervisorFilter = $activeRole === 'supervisor'
            ? $request->user()?->teacher
            : null;

        return [$year, $academicYears, $selectedYearId, $supervisorFilter];
    }
}
