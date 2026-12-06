<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Ujian\UjianPeriode;
use App\Services\Ujian\ClassLabelResolver;
use App\Services\Ujian\TingkatParser;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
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

        $summary = $analysis['summary'] ?? [];
        $sheet->setCellValue(
            'A1',
            'ANALISIS BUTIR SOAL CBT (N = '.$analysis['respondent_count'].' · Reliabilitas = '.($summary['reliability'] ?? 0).' ['.($summary['reliability_label'] ?? '-').'])'
        );
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $headers = [
            'A3' => 'No', 'B3' => 'Tipe', 'C3' => 'No. Soal', 'D3' => 'Cuplikan Soal',
            'E3' => 'Kesukaran (P)', 'F3' => 'Daya Pembeda (D)', 'G3' => 'Validitas (r)', 'H3' => 'Status', 'I3' => 'Rekomendasi',
        ];
        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }
        $sheet->getStyle('A3:I3')->applyFromArray([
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
            $sheet->setCellValue("I{$r}", $item['recommendation'] ?? '-');
            $r++;
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $matrixSheet = $spreadsheet->createSheet();
        $matrixSheet->setTitle('Matriks Jawaban');
        $matrixSheet->setCellValue('A1', 'MATRIKS CAPAIAN JAWABAN PER SISWA (1 = Benar, 0 = Salah)');
        $matrixSheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $matrixSheet->setCellValue('A3', 'No');
        $matrixSheet->setCellValue('B3', 'Nama Siswa');
        $matrixSheet->setCellValue('C3', 'Kelas');
        $matrixSheet->setCellValue('D3', 'Skor Total');

        $colIndex = 5;
        foreach ($analysis['items'] as $it) {
            $colLetter = Coordinate::stringFromColumnIndex($colIndex);
            $matrixSheet->setCellValue("{$colLetter}3", 'S'.$it['question_number']);
            $colIndex++;
        }

        $mr = 4;
        foreach (($analysis['raw_matrix'] ?? []) as $idx => $row) {
            $matrixSheet->setCellValue("A{$mr}", $idx + 1);
            $matrixSheet->setCellValue("B{$mr}", $row['student_name']);
            $matrixSheet->setCellValue("C{$mr}", $row['class_name']);
            $matrixSheet->setCellValue("D{$mr}", $row['total_score']);
            $ci = 5;
            foreach ($row['ratios'] as $val) {
                $colLetter = Coordinate::stringFromColumnIndex($ci);
                $matrixSheet->setCellValue("{$colLetter}{$mr}", $val);
                $ci++;
            }
            $mr++;
        }

        return $this->streamXlsx($spreadsheet, 'analisis_butir_cbt_'.$schedule->id.'_'.date('Ymd_His').'.xlsx');
    }

    public function exportRecap(CbtRecap $recap, ?string $rombel = null, ?Collection $allowedClassIds = null): StreamedResponse
    {
        $recap->loadMissing(['subject', 'ujianJenis', 'academicYear']);
        $cleanRombel = $rombel !== null ? trim($rombel) : '';
        $scores = $recap->scores()
            ->with('student')
            ->when($allowedClassIds !== null, fn ($q) => $allowedClassIds->isEmpty()
                ? $q->whereRaw('1 = 0')
                : $q->whereHas('student', fn ($sq) => $sq->whereIn('school_class_id', $allowedClassIds)))
            ->when($cleanRombel !== '', fn ($q) => $q->where('school_class_name', $cleanRombel))
            ->orderBy('student_name')
            ->get();
        $kkm = (float) ($recap->bank_config_snapshot['kkm'] ?? 75);
        $titleSuffix = $cleanRombel !== '' ? " ({$cleanRombel})" : '';

        $spreadsheet = new Spreadsheet;

        // Sheet 1: 1_Ringkasan
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('1_Ringkasan');
        $s1->setCellValue('A1', 'RINGKASAN REKAP NILAI CBT');
        $s1->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $s1->setCellValue('A3', 'Judul Ujian');
        $s1->setCellValue('B3', $recap->exam_title.$titleSuffix);
        $s1->setCellValue('A4', 'Kode Bank');
        $s1->setCellValue('B4', $recap->bank_code);
        $s1->setCellValue('A5', 'KKTP / KKM');
        $s1->setCellValue('B5', $kkm);

        $lastRow = max(4, 3 + $scores->count());
        $s1->setCellValue('A7', 'Jumlah Peserta');
        $s1->setCellValue('B7', "=COUNTA('2_Rekap_Nilai'!D4:D{$lastRow})");
        $s1->setCellValue('A8', 'Rata-rata Nilai Akhir');
        $s1->setCellValue('B8', "=IFERROR(AVERAGE('2_Rekap_Nilai'!H4:H{$lastRow}),0)");
        $s1->setCellValue('A9', 'Nilai Tertinggi');
        $s1->setCellValue('B9', "=IFERROR(MAX('2_Rekap_Nilai'!H4:H{$lastRow}),0)");
        $s1->setCellValue('A10', 'Nilai Terendah');
        $s1->setCellValue('B10', "=IFERROR(MIN('2_Rekap_Nilai'!H4:H{$lastRow}),0)");
        $s1->setCellValue('A11', 'Tuntas (>= KKTP)');
        $s1->setCellValue('B11', "=COUNTIF('2_Rekap_Nilai'!I4:I{$lastRow},\"Tuntas\")");
        foreach (range('A', 'B') as $col) {
            $s1->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 2: 2_Rekap_Nilai
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('2_Rekap_Nilai');
        $s2->setCellValue('A1', 'REKAP NILAI: '.$recap->exam_title.$titleSuffix);
        $s2->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $h2 = ['A3' => 'No', 'B3' => 'NIS', 'C3' => 'NISN', 'D3' => 'Nama Siswa', 'E3' => 'Rombel', 'F3' => 'Nilai Asli', 'G3' => 'Nilai Katrol', 'H3' => 'Nilai Akhir', 'I3' => 'Status KKTP'];
        foreach ($h2 as $cell => $label) {
            $s2->setCellValue($cell, $label);
        }
        $s2->getStyle('A3:I3')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD43B']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $r2 = 4;
        foreach ($scores as $idx => $s) {
            $final = $s->katrol_score !== null ? (float) $s->katrol_score : (float) $s->total_score;
            $s2->setCellValue("A{$r2}", $idx + 1);
            $s2->setCellValue("B{$r2}", $s->student?->nis ?? '-');
            $s2->setCellValue("C{$r2}", $s->student?->nisn ?? '-');
            $s2->setCellValue("D{$r2}", $s->student_name);
            $s2->setCellValue("E{$r2}", $s->school_class_name);
            $s2->setCellValue("F{$r2}", (float) $s->total_score);
            $s2->setCellValue("G{$r2}", $s->katrol_score !== null ? (float) $s->katrol_score : '');
            $s2->setCellValue("H{$r2}", $final);
            $s2->setCellValue("I{$r2}", $final >= $kkm ? 'Tuntas' : 'Remedial');
            $r2++;
        }
        foreach (range('A', 'I') as $col) {
            $s2->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 3: 3_Format_RDM
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('3_Format_RDM');
        $s3->setCellValue('A1', 'NISN');
        $s3->setCellValue('B1', 'Nama Siswa');
        $s3->setCellValue('C1', 'Nilai Akhir (Bulat)');
        $s3->getStyle('A1:C1')->getFont()->setBold(true);
        $r3 = 2;
        foreach ($scores as $s) {
            $final = $s->katrol_score !== null ? (float) $s->katrol_score : (float) $s->total_score;
            $s3->setCellValue("A{$r3}", $s->student?->nisn ?? '-');
            $s3->setCellValue("B{$r3}", $s->student_name);
            $s3->setCellValue("C{$r3}", (int) round($final));
            $r3++;
        }
        foreach (range('A', 'C') as $col) {
            $s3->getColumnDimension($col)->setAutoSize(true);
        }

        // Sheet 4: 4_Detail_Per_Soal
        $s4 = $spreadsheet->createSheet();
        $s4->setTitle('4_Detail_Per_Soal');
        $s4->setCellValue('A1', 'DETAIL SKOR PER NOMOR SOAL');
        $s4->getStyle('A1')->getFont()->setBold(true);
        $s4->setCellValue('A3', 'No');
        $s4->setCellValue('B3', 'Nama Siswa');
        if ($recap->cbt_schedule_id) {
            $sqByStudent = CbtStudentQuestion::query()
                ->where('cbt_schedule_id', $recap->cbt_schedule_id)
                ->orderBy('question_type')
                ->orderBy('original_number')
                ->get()
                ->groupBy('student_id');
            $firstStudentRows = $sqByStudent->first() ?? collect();
            $ci = 3;
            foreach ($firstStudentRows as $sqHead) {
                $colL = Coordinate::stringFromColumnIndex($ci);
                $s4->setCellValue("{$colL}3", 'S'.$sqHead->original_number);
                $ci++;
            }
            $r4 = 4;
            foreach ($scores as $idx => $s) {
                $s4->setCellValue("A{$r4}", $idx + 1);
                $s4->setCellValue("B{$r4}", $s->student_name);
                $ci = 3;
                foreach ($sqByStudent->get($s->student_id, collect()) as $sq) {
                    $colL = Coordinate::stringFromColumnIndex($ci);
                    $val = $sq->is_manual_graded && $sq->corrected_score !== null ? (float) $sq->corrected_score : (float) $sq->max_point;
                    $s4->setCellValue("{$colL}{$r4}", $val);
                    $ci++;
                }
                $r4++;
            }
        }

        // Sheet 5: 5_Remedial_Susulan
        $s5 = $spreadsheet->createSheet();
        $s5->setTitle('5_Remedial_Susulan');
        $s5->setCellValue('A1', 'DAFTAR REMEDIAL (< KKTP '.$kkm.')');
        $s5->getStyle('A1')->getFont()->setBold(true);
        $s5->setCellValue('A3', 'No');
        $s5->setCellValue('B3', 'NISN');
        $s5->setCellValue('C3', 'Nama Siswa');
        $s5->setCellValue('D3', 'Kelas');
        $s5->setCellValue('E3', 'Nilai Akhir');
        $r5 = 4;
        $remNo = 1;
        foreach ($scores as $s) {
            $final = $s->katrol_score !== null ? (float) $s->katrol_score : (float) $s->total_score;
            if ($final < $kkm) {
                $s5->setCellValue("A{$r5}", $remNo++);
                $s5->setCellValue("B{$r5}", $s->student?->nisn ?? '-');
                $s5->setCellValue("C{$r5}", $s->student_name);
                $s5->setCellValue("D{$r5}", $s->school_class_name);
                $s5->setCellValue("E{$r5}", $final);
                $r5++;
            }
        }
        foreach (range('A', 'E') as $col) {
            $s5->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $fileSlug = $cleanRombel !== '' ? '_'.str_replace(' ', '_', $cleanRombel) : '';

        return $this->streamXlsx($spreadsheet, 'rekap_cbt_'.$recap->id.$fileSlug.'_'.date('Ymd_His').'.xlsx');
    }

    public function exportClassLeger(UjianPeriode $periode, SchoolClass $schoolClass, string $source = 'final'): StreamedResponse
    {
        $leger = app(RecapService::class)->buildClassLeger($periode, $schoolClass, $source);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Leger '.$schoolClass->name);

        $sheet->setCellValue('A1', 'LEGER NILAI CBT - '.$schoolClass->name.' ('.$periode->nama_periode.')');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $sheet->setCellValue('A3', 'No');
        $sheet->setCellValue('B3', 'NISN');
        $sheet->setCellValue('C3', 'Nama Siswa');
        $colIdx = 4;
        foreach ($leger['subjects'] as $subj) {
            $colL = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue("{$colL}3", $subj['name']);
            $colIdx++;
        }
        foreach (['Jumlah', 'Rata-rata', 'Peringkat', 'Status'] as $extraHeader) {
            $colL = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue("{$colL}3", $extraHeader);
            $colIdx++;
        }

        $r = 4;
        foreach ($leger['rows'] as $idx => $row) {
            $sheet->setCellValue("A{$r}", $idx + 1);
            $sheet->setCellValue("B{$r}", $row['nisn'] ?? '-');
            $sheet->setCellValue("C{$r}", $row['name']);
            $ci = 4;
            foreach ($leger['subjects'] as $subj) {
                $colL = Coordinate::stringFromColumnIndex($ci);
                $val = $row['scores'][$subj['schedule_id']] ?? null;
                $sheet->setCellValue("{$colL}{$r}", $val ?? '-');
                $ci++;
            }
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($ci++).$r, $row['total']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($ci++).$r, $row['average']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($ci++).$r, $row['rank']);
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($ci).$r, $row['is_passed'] ? 'Tuntas' : 'Perlu Perhatian');
            $r++;
        }

        return $this->streamXlsx($spreadsheet, 'leger_cbt_'.str_replace(' ', '_', $schoolClass->name).'_'.date('Ymd_His').'.xlsx');
    }

    public function exportRemedialAndSusulan(CbtSchedule $schedule): StreamedResponse
    {
        $schedule->load(['questionBank.subject', 'ujianJenis', 'ujianJadwal']);
        $kkm = (float) ($schedule->questionBank?->kkm ?? 75);

        $scores = CbtStudentScore::with(['student.user', 'student.schoolClass'])
            ->where('cbt_schedule_id', $schedule->id)
            ->get();

        $remedialScores = $scores->filter(function (CbtStudentScore $s) use ($kkm): bool {
            $final = $s->katrol_score !== null ? (float) $s->katrol_score : (float) $s->total_score;

            return $final < $kkm;
        })->sortBy(fn (CbtStudentScore $s): string => $s->student?->user?->name ?? '')->values();

        $finishedStudentIds = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('status', CbtStudentDuration::STATUS_FINISHED)
            ->pluck('student_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $targetClassIds = $this->resolveTargetClassIds($schedule);
        $susulanStudents = empty($targetClassIds)
            ? collect()
            : Student::with(['user', 'schoolClass'])
                ->whereIn('school_class_id', $targetClassIds)
                ->whereNotIn('id', $finishedStudentIds)
                ->get()
                ->sortBy(fn (Student $s): string => ($s->schoolClass?->name ?? '').($s->user?->name ?? ''))
                ->values();

        $spreadsheet = new Spreadsheet;
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Remedial');

        $sheet1->setCellValue('A1', 'DAFTAR REMEDIAL (< KKTP '.$kkm.') - '.($schedule->questionBank?->subject?->name ?? '-'));
        $sheet1->mergeCells('A1:G1');
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $remedialHeaders = ['A3' => 'No', 'B3' => 'NISN', 'C3' => 'Nama Siswa', 'D3' => 'Kelas', 'E3' => 'Nilai Murni', 'F3' => 'Nilai Akhir', 'G3' => 'Selisih KKTP'];
        foreach ($remedialHeaders as $cell => $label) {
            $sheet1->setCellValue($cell, $label);
        }
        $sheet1->getStyle('A3:G3')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFE3E3']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $r = 4;
        foreach ($remedialScores as $idx => $s) {
            $final = $s->katrol_score !== null ? (float) $s->katrol_score : (float) $s->total_score;
            $sheet1->setCellValue("A{$r}", $idx + 1);
            $sheet1->setCellValue("B{$r}", $s->student?->nisn ?? '-');
            $sheet1->setCellValue("C{$r}", $s->student?->user?->name ?? '-');
            $sheet1->setCellValue("D{$r}", $s->student?->schoolClass?->name ?? '-');
            $sheet1->setCellValue("E{$r}", (float) $s->total_score);
            $sheet1->setCellValue("F{$r}", $final);
            $sheet1->setCellValue("G{$r}", round($final - $kkm, 2));
            $r++;
        }
        foreach (range('A', 'G') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Susulan');
        $sheet2->setCellValue('A1', 'DAFTAR SUSULAN (BELUM SELESAI UJIAN) - '.($schedule->questionBank?->subject?->name ?? '-'));
        $sheet2->mergeCells('A1:E1');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $susulanHeaders = ['A3' => 'No', 'B3' => 'NISN', 'C3' => 'Nama Siswa', 'D3' => 'Kelas', 'E3' => 'Status'];
        foreach ($susulanHeaders as $cell => $label) {
            $sheet2->setCellValue($cell, $label);
        }
        $sheet2->getStyle('A3:E3')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF3BF']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $r2 = 4;
        foreach ($susulanStudents as $idx => $st) {
            $sheet2->setCellValue("A{$r2}", $idx + 1);
            $sheet2->setCellValue("B{$r2}", $st->nisn ?? '-');
            $sheet2->setCellValue("C{$r2}", $st->user?->name ?? '-');
            $sheet2->setCellValue("D{$r2}", $st->schoolClass?->name ?? '-');
            $sheet2->setCellValue("E{$r2}", 'Belum Selesai / Susulan');
            $r2++;
        }
        foreach (range('A', 'E') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->streamXlsx($spreadsheet, 'remedial_susulan_cbt_'.$schedule->id.'_'.date('Ymd_His').'.xlsx');
    }

    /**
     * @return array<int, int>
     */
    private function resolveTargetClassIds(CbtSchedule $schedule): array
    {
        $jadwal = $schedule->ujianJadwal;
        if ($jadwal) {
            if ($jadwal->school_class_id !== null) {
                return [(int) $jadwal->school_class_id];
            }
            $levels = $jadwal->getTargetLevels();

            return SchoolClass::query()
                ->when($schedule->academic_year_id, fn ($q) => $q->where('academic_year_id', $schedule->academic_year_id))
                ->get()
                ->filter(function (SchoolClass $c) use ($levels): bool {
                    $lvl = ClassLabelResolver::levelFromName($c->name) ?? TingkatParser::parseSingle((string) $c->level);

                    return $lvl !== null && in_array($lvl, $levels, true);
                })
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        return array_map('intval', $schedule->questionBank?->target_class_ids ?? []);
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
