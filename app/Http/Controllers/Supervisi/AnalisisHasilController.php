<?php

namespace App\Http\Controllers\Supervisi;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\Supervisi\SupervisiSupervisor;
use App\Services\Supervisi\SupervisiAnalisisGlobalService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalisisHasilController extends Controller
{
    public function __construct(
        private readonly SupervisiAnalisisGlobalService $analisisService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $analysis = $this->analisisService->buildGlobalAnalysis(
            $filters['referenceYear'],
            $filters['scope'],
            $filters['kategori'],
            $filters['supervisorTeacherId']
        );

        return view('supervisi.analisis.index', array_merge($filters, [
            'analysis' => $analysis,
        ]));
    }

    public function print(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $analysis = $this->analisisService->buildGlobalAnalysis(
            $filters['referenceYear'],
            $filters['scope'],
            $filters['kategori'],
            $filters['supervisorTeacherId']
        );

        $orientation = $request->query('orientation') === 'landscape' ? 'landscape' : 'portrait';
        $catatanKepala = trim((string) $request->query('catatan_kepala', ''));
        if ($catatanKepala === '') {
            $catatanKepala = $analysis['default_conclusion'];
        }

        $setting = AttendanceSetting::with('headmasterTeacher.user')->first();

        return view('supervisi.analisis.print', array_merge($filters, [
            'analysis' => $analysis,
            'orientation' => $orientation,
            'catatanKepala' => $catatanKepala,
            'setting' => $setting,
        ]));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->resolveFilters($request);
        $analysis = $this->analisisService->buildGlobalAnalysis(
            $filters['referenceYear'],
            $filters['scope'],
            $filters['kategori'],
            $filters['supervisorTeacherId']
        );

        $spreadsheet = new Spreadsheet;

        // Sheet 1: Matriks Rekapitulasi Semua Guru
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Global Guru');
        $sheet->setCellValue('A1', 'LAPORAN ANALISIS HASIL SUPERVISI PEMBELAJARAN');
        $sheet->setCellValue('A2', $analysis['period_label']);
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $headers = [
            'A4' => 'No',
            'B4' => 'Nama Guru',
            'C4' => 'NIP',
            'D4' => 'Kelas / Mapel',
            'E4' => 'Supervisor',
            'F4' => 'Perencanaan',
            'G4' => 'Pelaksanaan',
            'H4' => 'Penilaian',
            'I4' => 'Nilai Akhir',
            'J4' => 'Predikat',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $sheet->getStyle('A4:J4')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD43B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $rowNum = 5;
        foreach ($analysis['teacher_matrix'] as $idx => $row) {
            $sheet->setCellValue("A{$rowNum}", $idx + 1);
            $sheet->setCellValue("B{$rowNum}", $row['name']);
            $sheet->setCellValue("C{$rowNum}", $row['nip']);
            $sheet->setCellValue("D{$rowNum}", $row['class_subject']);
            $sheet->setCellValue("E{$rowNum}", $row['supervisor_name']);
            $sheet->setCellValue("F{$rowNum}", $row['perencanaan'] ?? '-');
            $sheet->setCellValue("G{$rowNum}", $row['pelaksanaan'] ?? '-');
            $sheet->setCellValue("H{$rowNum}", $row['penilaian'] ?? '-');
            $sheet->setCellValue("I{$rowNum}", $row['nilai_akhir'] ?? '-');
            $sheet->setCellValue("J{$rowNum}", $row['predikat']);
            $rowNum++;
        }

        if ($rowNum > 5) {
            $sheet->getStyle('A5:J'.($rowNum - 1))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: Distribusi Predikat & Analisis Aspek
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Ringkasan & Aspek');
        $sheet2->setCellValue('A1', 'DISTRIBUSI CAPAIAN MUTU GURU');
        $sheet2->getStyle('A1')->getFont()->setBold(true);
        $sheet2->setCellValue('A2', 'Predikat');
        $sheet2->setCellValue('B2', 'Jumlah Guru');
        $sheet2->setCellValue('C2', 'Persentase (%)');
        $sheet2->getStyle('A2:C2')->getFont()->setBold(true);

        $r2 = 3;
        foreach ($analysis['distribution'] as $dist) {
            $sheet2->setCellValue("A{$r2}", $dist['label']);
            $sheet2->setCellValue("B{$r2}", $dist['count']);
            $sheet2->setCellValue("C{$r2}", $dist['percent']);
            $r2++;
        }

        $r2 += 1;
        $sheet2->setCellValue("A{$r2}", 'TOP 5 ASPEK TERKUAT');
        $sheet2->getStyle("A{$r2}")->getFont()->setBold(true);
        $r2++;
        foreach ($analysis['aspect_analysis']['top_strongest'] as $asp) {
            $sheet2->setCellValue("A{$r2}", $asp['nama_aspek']);
            $sheet2->setCellValue("B{$r2}", $asp['komponen']);
            $sheet2->setCellValue("C{$r2}", $asp['percent'].'%');
            $r2++;
        }

        $r2 += 1;
        $sheet2->setCellValue("A{$r2}", 'TOP 5 ASPEK PERLU PEMBINAAN');
        $sheet2->getStyle("A{$r2}")->getFont()->setBold(true);
        $r2++;
        foreach ($analysis['aspect_analysis']['top_weakest'] as $asp) {
            $sheet2->setCellValue("A{$r2}", $asp['nama_aspek']);
            $sheet2->setCellValue("B{$r2}", $asp['komponen']);
            $sheet2->setCellValue("C{$r2}", $asp['percent'].'%');
            $r2++;
        }

        foreach (range('A', 'C') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $writer = new Xlsx($spreadsheet);
        $filename = 'analisis_hasil_supervisi_'.date('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request): array
    {
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester();

        $selectedYearId = (string) $request->query('academic_year_id', $activeYear?->id ? (string) $activeYear->id : '');
        $referenceYear = ($selectedYearId !== '' ? $academicYears->firstWhere('id', (int) $selectedYearId) : null)
            ?? $activeYear
            ?? $academicYears->firstOrFail();

        $scope = $request->query('scope', 'semester') === 'tahun' ? 'tahun' : 'semester';
        $kategori = (string) $request->query('kategori', 'all');
        if (! in_array($kategori, ['all', 'pmm_reguler', 'kma_6334'], true)) {
            $kategori = 'all';
        }

        $selectedSupervisorId = (string) $request->query('supervisor_teacher_id', 'all');
        $supervisorTeacherId = ($selectedSupervisorId !== 'all' && $selectedSupervisorId !== '')
            ? (int) $selectedSupervisorId
            : null;

        $supervisors = SupervisiSupervisor::with('teacher.user')
            ->active()
            ->orderBy('id')
            ->get();

        return [
            'academicYears' => $academicYears,
            'activeYear' => $activeYear,
            'referenceYear' => $referenceYear,
            'selectedYearId' => (string) $referenceYear->id,
            'scope' => $scope,
            'kategori' => $kategori,
            'selectedSupervisorId' => $selectedSupervisorId,
            'supervisorTeacherId' => $supervisorTeacherId,
            'supervisors' => $supervisors,
        ];
    }
}
