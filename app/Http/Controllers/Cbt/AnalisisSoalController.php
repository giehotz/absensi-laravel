<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtSchedule;
use App\Services\Cbt\ExcelExportService;
use App\Services\Cbt\ItemAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalisisSoalController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function index(Request $request, ItemAnalysisService $itemAnalysisService): View
    {
        $schedules = $this->accessibleSchedulesQuery($request)
            ->orderByDesc('start_date')
            ->get();

        $selectedScheduleId = $request->filled('cbt_schedule_id')
            ? $request->integer('cbt_schedule_id')
            : $schedules->first()?->id;

        $selectedSchedule = $selectedScheduleId
            ? $schedules->firstWhere('id', $selectedScheduleId)
            : null;

        $analysis = null;
        if ($selectedSchedule) {
            $this->authorizeScheduleRead($request, $selectedSchedule);
            $analysis = $itemAnalysisService->analyzeSchedule($selectedSchedule);
        }

        return view('cbt.analisis.index', compact(
            'schedules',
            'selectedSchedule',
            'analysis'
        ));
    }

    public function export(Request $request, CbtSchedule $schedule, ExcelExportService $excelExportService): StreamedResponse
    {
        $this->authorizeScheduleRead($request, $schedule);

        return $excelExportService->exportItemAnalysis($schedule);
    }
}
