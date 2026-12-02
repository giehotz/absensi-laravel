<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentScore;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    public function __construct(
        private readonly ItemAnalysisService $analysisService,
    ) {}

    public function exportScheduleScores(CbtSchedule $schedule): StreamedResponse
    {
        $schedule->load(['questionBank.subject', 'ujianJenis']);
        $scores = CbtStudentScore::with(['student.user', 'student.schoolClass'])
            ->where('cbt_schedule_id', $schedule->id)
            ->get()
            ->sortBy(fn (CbtStudentScore $s): string => $s->student?->user?->name ?? '')
            ->values();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nilai CBT');

        $sheet->setCellValue('A1', 'DAFTAR NILAI UJIAN CBT: '.($schedule->questionBank?->subject?->name ?? '-'));
        $sheet->setCellValue('A2', ($schedule->ujianJenis?->nama_jenis ?? 'Ujian').' · Bank: '.($schedule->questionBank?->bank_code ?? '-'));
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headers = [
            'A4' => 'No', 'B4' => 'Nama Siswa', 'C4' => 'NIS', 'D4' => 'Kelas',
            'E4' => 'PG', 'F4' => 'PG Kompleks', 'G4' => 'Menjodohkan',
            'H4' => 'Isian', 'I4' => 'Esai', 'J4' => 'Total', 'K4' => 'Katrol',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }
        $sheet->getStyle('A4:K4')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD43B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $r = 5;
        foreach ($scores as $idx => $s) {
            $sheet->setCellValue("A{$r}", $idx + 1);
            $sheet->setCellValue("B{$r}", $s->student?->user?->name ?? '-');
            $sheet->setCellValue("C{$r}", $s->student?->nis ?? '-');
            $sheet->setCellValue("D{$r}", $s->student?->schoolClass?->name ?? '-');
            $sheet->setCellValue("E{$r}", $s->pg_score);
            $sheet->setCellValue("F{$r}", $s->kompleks_score);
            $sheet->setCellValue("G{$r}", $s->jodohkan_score);
            $sheet->setCellValue("H{$r}", $s->isian_score);
            $sheet->setCellValue("I{$r}", $s->esai_score);
            $sheet->setCellValue("J{$r}", $s->total_score);
            $sheet->setCellValue("K{$r}", $s->katrol_score ?? '-');
            $r++;
        }

        if ($r > 5) {
            $sheet->getStyle('A5:K'.($r - 1))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->streamXlsx($spreadsheet, 'nilai_cbt_'.$schedule->id.'_'.date('Ymd_His').'.xlsx');
    }

    public function exportItemAnalysis(CbtSchedule $schedule): StreamedResponse
    {
        $analysis = $this->analysisService->analyzeSchedule($schedule);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Analisis Butir Soal');

        $sheet->setCellValue('A1', 'ANALISIS BUTIR SOAL CBT (N = '.$analysis['respondent_count'].' · r Tabel = '.$analysis['r_table'].')');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $headers = [
            'A3' => 'No', 'B3' => 'Tipe', 'C3' => 'No. Soal', 'D3' => 'Cuplikan Soal',
            'E3' => 'Kesukaran (P)', 'F3' => 'Daya Pembeda (D)', 'G3' => 'Validitas (r)', 'H3' => 'Status',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }
        $sheet->getStyle('A3:H3')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD43B']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $r = 4;
        foreach ($analysis['items'] as $idx => $item) {
            $sheet->setCellValue("A{$r}", $idx + 1);
            $sheet->setCellValue("B{$r}", $item['question_type']);
            $sheet->setCellValue("C{$r}", $item['question_number']);
            $sheet->setCellValue("D{$r}", $item['question_excerpt']);
            $sheet->setCellValue("E{$r}", $item['p_value'].' ('.$item['p_label'].')');
            $sheet->setCellValue("F{$r}", $item['d_value'].' ('.$item['d_label'].')');
            $sheet->setCellValue("G{$r}", $item['r_value']);
            $sheet->setCellValue("H{$r}", $item['is_valid'] ? 'Valid' : 'Tidak Valid');
            $r++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->streamXlsx($spreadsheet, 'analisis_butir_cbt_'.$schedule->id.'_'.date('Ymd_His').'.xlsx');
    }

    public function exportRecap(CbtRecap $recap): StreamedResponse
    {
        $scores = $recap->scores()->orderBy('student_name')->get();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Nilai CBT');

        $sheet->setCellValue('A1', $recap->exam_title);
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $headers = [
            'A3' => 'No', 'B3' => 'Nama Siswa', 'C3' => 'No. Peserta', 'D3' => 'Kelas',
            'E3' => 'PG', 'F3' => 'PG Kompleks', 'G3' => 'Menjodohkan',
            'H3' => 'Isian', 'I3' => 'Esai', 'J3' => 'Total', 'K3' => 'Katrol',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }
        $sheet->getStyle('A3:K3')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD43B']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $r = 4;
        foreach ($scores as $idx => $s) {
            $sheet->setCellValue("A{$r}", $idx + 1);
            $sheet->setCellValue("B{$r}", $s->student_name);
            $sheet->setCellValue("C{$r}", $s->participant_number ?? '-');
            $sheet->setCellValue("D{$r}", $s->school_class_name);
            $sheet->setCellValue("E{$r}", $s->pg_score);
            $sheet->setCellValue("F{$r}", $s->kompleks_score);
            $sheet->setCellValue("G{$r}", $s->jodohkan_score);
            $sheet->setCellValue("H{$r}", $s->isian_score);
            $sheet->setCellValue("I{$r}", $s->esai_score);
            $sheet->setCellValue("J{$r}", $s->total_score);
            $sheet->setCellValue("K{$r}", $s->katrol_score ?? '-');
            $r++;
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->streamXlsx($spreadsheet, 'rekap_cbt_'.$recap->id.'_'.date('Ymd_His').'.xlsx');
    }

    private function streamXlsx(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
