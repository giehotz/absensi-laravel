<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class QuestionImportService
{
    private const PREVIEW_TTL_MINUTES = 60;

    /**
     * @var array<int, string>
     */
    private const TYPE_LABELS = [
        CbtQuestion::TYPE_PG => 'Pilihan Ganda',
        CbtQuestion::TYPE_PG_KOMPLEKS => 'PG Kompleks',
        CbtQuestion::TYPE_MENJODOHKAN => 'Menjodohkan',
        CbtQuestion::TYPE_ISIAN => 'Isian Singkat',
        CbtQuestion::TYPE_ESAI => 'Esai / Uraian',
    ];

    public function __construct(
        private readonly QuestionBankService $bankService,
        private readonly QuestionMediaService $media,
    ) {}

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $guide = $spreadsheet->getActiveSheet();
        $guide->setTitle('Petunjuk');
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Soal');

        $guide->setCellValue('A1', 'Template Import Bank Soal CBT');
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $guide->setCellValue('A2', 'Isi soal pada sheet "Soal". Jangan mengubah urutan kolom.');
        $guide->setCellValue('A4', 'Struktur Kolom');
        $guide->getStyle('A4')->getFont()->setBold(true)->setSize(12);

        $guide->fromArray([
            'No', 'Jenis (1-5)', 'Soal', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Kunci Jawaban', 'Kesulitan (1-10)', 'Tampilkan (1/0)',
        ], null, 'A5');

        $guideRows = [
            [1, 'Isi opsi A sampai sesuai jumlah opsi bank soal. Kunci jawaban berupa satu huruf opsi, contoh: A.'],
            [2, 'Isi minimal dua opsi. Kunci jawaban berupa daftar huruf dipisah koma, contoh: A,C.'],
            [3, 'Setiap sel opsi berisi pasangan "kiri => kanan". Kunci jawaban opsional berisi "model:1;type:2" (model 1=garis, 2=tabel; type 2=satu jawaban, 1=banyak jawaban).'],
            [4, 'Kunci jawaban adalah jawaban utama. Alternatif jawaban dipisah tanda |.'],
            [5, 'Kunci jawaban berisi rubrik penilaian, boleh teks atau HTML.'],
        ];

        $row = 7;

        foreach ($guideRows as [$type, $instruction]) {
            $guide->setCellValue("A{$row}", 'Jenis '.$type);
            $guide->setCellValue("B{$row}", $instruction);
            $guide->mergeCells("B{$row}:K{$row}");
            $guide->getStyle("A{$row}")->getFont()->setBold(true);
            $guide->getStyle("A{$row}:K{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            $guide->getRowDimension($row)->setRowHeight(34);
            $row++;
        }

        $row++;
        $guide->setCellValue("A{$row}", 'Catatan');
        $guide->getStyle("A{$row}")->getFont()->setBold(true);
        $row++;
        $guide->setCellValue("A{$row}", 'Gambar dapat ditempel langsung pada sel Soal atau sel Opsi; sistem mengekstrak gambar secara otomatis.');
        $guide->mergeCells("A{$row}:K{$row}");
        $row++;
        $guide->setCellValue("A{$row}", 'Kolom "Tampilkan" berisi 1 (tampil) atau 0 (tidak tampil). Kosongkan untuk nilai default 1.');
        $guide->mergeCells("A{$row}:K{$row}");
        $row++;
        $guide->setCellValue("A{$row}", 'Untuk format Word (.docx), unduh template AKM lalu unggah pada halaman import; tabel akan dibaca otomatis oleh browser.');
        $guide->mergeCells("A{$row}:K{$row}");

        $guide->getColumnDimension('A')->setWidth(12);
        $guide->getColumnDimension('B')->setWidth(110);

        $headers = ['No', 'Jenis (1-5)', 'Soal', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Kunci Jawaban', 'Kesulitan (1-10)', 'Tampilkan (1/0)'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('A1:K1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFD3F9D8');
        $sheet->getStyle('A1:K1')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('000000');
        $sheet->freezePane('A2');

        $widths = ['A' => 6, 'B' => 10, 'C' => 60, 'D' => 24, 'E' => 24, 'F' => 24, 'G' => 24, 'H' => 24, 'I' => 26, 'J' => 14, 'K' => 14];

        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $this->applyListValidation($sheet, 'B2:B500', '"1,2,3,4,5"');
        $this->applyListValidation($sheet, 'K2:K500', '"1,0"');

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'template-import-bank-soal-cbt.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function previewFromSpreadsheet(UploadedFile $file, CbtQuestionBank $bank, User $user): array
    {
        $token = $this->startPreviewSession($bank, $user);
        $rows = [];
        $errors = [];
        $storedPaths = [];

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getSheetByName('Soal') ?? $spreadsheet->getActiveSheet();
            $drawings = $this->storeWorksheetDrawings($sheet, $bank, $token);
            $highestRow = max(2, (int) $sheet->getHighestDataRow());

            for ($rowNumber = 2; $rowNumber <= $highestRow; $rowNumber++) {
                $cells = [];

                for ($column = 0; $column <= 10; $column++) {
                    $cells[$column] = $this->cellValue($sheet, $column, $rowNumber);
                }

                foreach ($drawings[$rowNumber] ?? [] as $drawing) {
                    $target = $drawing['column'] >= 2 ? $drawing['column'] : 2;
                    $target = min($target, 7);
                    $imageTag = '<p><img src="'.$drawing['url'].'" alt=""></p>';
                    $cells[$target] = trim($cells[$target].$imageTag);
                }

                if ($this->isEmptySpreadsheetRow($cells)) {
                    continue;
                }

                $row = $this->buildPreviewRow($rowNumber, $cells, $bank, $storedPaths);
                $rows[] = $row;
            }
        } catch (Throwable $exception) {
            $errors[] = 'Gagal membaca file Excel: '.$exception->getMessage();
        }

        return $this->finishPreview($bank, $user, $token, 'xlsx', $rows, $errors, $storedPaths);
    }

    /**
     * @return array<string, mixed>
     */
    public function previewFromDocumentHtml(string $html, CbtQuestionBank $bank, User $user): array
    {
        $token = $this->startPreviewSession($bank, $user);
        $rows = [];
        $errors = [];
        $storedPaths = [];

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><cbt-root>'.$html.'</cbt-root>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $sequence = 1;

        foreach ($dom->getElementsByTagName('table') as $table) {
            if ($this->isNestedTable($table)) {
                continue;
            }

            $tableRows = $this->extractDirectTableRows($dom, $table);

            if ($tableRows === []) {
                continue;
            }

            if ($this->isGarudaWordTable($tableRows)) {
                foreach ($this->parseGarudaTable($tableRows) as $garudaQuestion) {
                    $rows[] = $this->buildGarudaPreviewRow($sequence, $garudaQuestion, $bank, $storedPaths);
                    $sequence++;
                }

                continue;
            }

            foreach ($tableRows as $cells) {
                if (count($cells) < 3) {
                    continue;
                }

                $type = (int) $this->plain($cells[1] ?? '');

                if (! in_array($type, array_keys(self::TYPE_LABELS), true)) {
                    continue;
                }

                $normalizedCells = [];

                foreach (range(0, 10) as $index) {
                    $normalizedCells[$index] = $cells[$index] ?? '';
                }

                $rows[] = $this->buildPreviewRow($sequence, $normalizedCells, $bank, $storedPaths);
                $sequence++;
            }
        }

        if ($rows === []) {
            $errors[] = 'Tidak ada tabel soal yang dikenali dari dokumen Word. Pastikan dokumen memakai template Word resmi atau tabel dengan kolom No, Jenis, Soal, Opsi A-E, Kunci, Kesulitan, dan Tampilkan.';
        }

        return $this->finishPreview($bank, $user, $token, 'docx', $rows, $errors, $storedPaths);
    }

    private function isNestedTable(DOMElement $table): bool
    {
        $parent = $table->parentNode;

        while ($parent instanceof DOMElement) {
            if (in_array(Str::lower($parent->tagName), ['td', 'th'], true)) {
                return true;
            }

            $parent = $parent->parentNode;
        }

        return false;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function extractDirectTableRows(DOMDocument $dom, DOMElement $table): array
    {
        $result = [];

        foreach ($table->getElementsByTagName('tr') as $tr) {
            $closestTable = $tr->parentNode;

            while ($closestTable instanceof DOMElement && Str::lower($closestTable->tagName) !== 'table') {
                $closestTable = $closestTable->parentNode;
            }

            if ($closestTable !== $table) {
                continue;
            }

            $cells = [];

            foreach ($tr->childNodes as $child) {
                if ($child instanceof DOMElement && in_array(Str::lower($child->tagName), ['td', 'th'], true)) {
                    $cells[] = $this->innerNodeHtml($dom, $child);
                }
            }

            if ($cells !== []) {
                $result[] = $cells;
            }
        }

        return $result;
    }

    /**
     * @param  array<int, array<int, string>>  $tableRows
     */
    private function isGarudaWordTable(array $tableRows): bool
    {
        foreach ($tableRows as $index => $cells) {
            if ($index === 0 && count($cells) >= 3 && Str::contains(Str::upper($this->plain($cells[2])), 'JENIS')) {
                return true;
            }

            if (count($cells) >= 4 && in_array((int) $this->plain($cells[2] ?? ''), array_keys(self::TYPE_LABELS), true)) {
                $col1 = $this->plain($cells[1] ?? '');

                if (! is_numeric($col1) || count($cells) === 4 || count($cells) === 6 || count($cells) === 9) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<int, string>>  $tableRows
     * @return array<int, array<string, mixed>>
     */
    private function parseGarudaTable(array $tableRows): array
    {
        $questions = [];
        $current = null;

        $flush = function () use (&$current, &$questions): void {
            if ($current === null) {
                return;
            }

            $hasQuestion = $this->plain($current['question_html']) !== '' || str_contains($current['question_html'], '<img');
            $hasPayload = $current['options'] !== []
                || $current['rows'] !== []
                || $current['cols'] !== []
                || $this->plain($current['answer_html']) !== '';

            if ($hasQuestion || $hasPayload) {
                $questions[] = $current;
            }

            $current = null;
        };

        foreach ($tableRows as $cells) {
            $jenisCandidate = $this->plain($cells[2] ?? '');

            if (count($cells) >= 4 && is_numeric($jenisCandidate) && in_array((int) $jenisCandidate, array_keys(self::TYPE_LABELS), true)) {
                $flush();
                $type = (int) $jenisCandidate;
                $current = [
                    'type' => $type,
                    'question_html' => $cells[1] ?? '',
                    'options' => [],
                    'correct' => [],
                    'rows' => [],
                    'cols' => [],
                    'pairs' => [],
                    'answer_html' => '',
                ];

                if (in_array($type, [CbtQuestion::TYPE_PG, CbtQuestion::TYPE_PG_KOMPLEKS], true) && count($cells) >= 6) {
                    $optKey = Str::lower(trim($this->plain($cells[3])));

                    if ($optKey !== '') {
                        $current['options'][$optKey] = $cells[4] ?? '';

                        if (Str::upper(trim($this->plain($cells[5]))) === 'V') {
                            $current['correct'][] = $optKey;
                        }
                    }
                } elseif ($type === CbtQuestion::TYPE_MENJODOHKAN && count($cells) >= 9) {
                    $this->appendGarudaMatchingRow($current, array_slice($cells, 3, 6));
                } elseif (in_array($type, [CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI], true)) {
                    $current['answer_html'] = $cells[3] ?? '';
                }

                continue;
            }

            if ($current === null) {
                continue;
            }

            if (in_array($current['type'], [CbtQuestion::TYPE_PG, CbtQuestion::TYPE_PG_KOMPLEKS], true) && count($cells) >= 3) {
                $optKey = Str::lower(trim($this->plain($cells[0])));

                if ($optKey !== '') {
                    $current['options'][$optKey] = $cells[1] ?? '';

                    if (Str::upper(trim($this->plain($cells[2]))) === 'V') {
                        $current['correct'][] = $optKey;
                    }
                }
            } elseif ($current['type'] === CbtQuestion::TYPE_MENJODOHKAN && count($cells) >= 6) {
                $this->appendGarudaMatchingRow($current, array_slice($cells, 0, 6));
            }
        }

        $flush();

        return $questions;
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<int, string>  $slice
     */
    private function appendGarudaMatchingRow(array &$current, array $slice): void
    {
        $rowCode = Str::upper(trim($this->plain($slice[0] ?? '')));
        $rowHtml = $slice[1] ?? '';
        $colCode = Str::upper(trim($this->plain($slice[2] ?? '')));
        $colHtml = $slice[3] ?? '';
        $keyLeft = Str::upper(trim($this->plain($slice[4] ?? '')));
        $keyRight = Str::upper(trim($this->plain($slice[5] ?? '')));

        if ($rowCode !== '' && ($this->plain($rowHtml) !== '' || str_contains($rowHtml, '<img'))) {
            $current['rows'][$rowCode] = $rowHtml;
        }

        if ($colCode !== '' && ($this->plain($colHtml) !== '' || str_contains($colHtml, '<img'))) {
            $current['cols'][$colCode] = $colHtml;
        }

        if ($keyLeft !== '' && $keyRight !== '') {
            $targets = preg_split('/[,;|\s]+/', $keyRight) ?: [];
            $targets = array_values(array_filter(array_map('trim', $targets)));

            if ($targets !== []) {
                $current['pairs'][$keyLeft] = array_values(array_unique(array_merge(
                    $current['pairs'][$keyLeft] ?? [],
                    $targets
                )));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<int, string>  $storedPaths
     * @return array<string, mixed>
     */
    private function buildGarudaPreviewRow(int $rowNumber, array $item, CbtQuestionBank $bank, array &$storedPaths): array
    {
        $type = (int) $item['type'];
        $errors = [];
        $questionHtml = $this->media->processHtml($item['question_html'], $bank->id, $type, $rowNumber);

        if ($this->plain($questionHtml) === '' && ! str_contains($questionHtml, '<img')) {
            $errors[] = 'Teks soal tidak boleh kosong.';
        }

        $options = null;
        $answerKey = [];

        if ($type === CbtQuestion::TYPE_PG) {
            $options = [];
            foreach ($item['options'] as $key => $html) {
                $options[$key] = $this->media->processHtml((string) $html, $bank->id, $type, $rowNumber);
            }
            $answerKey = ['correct' => Str::upper((string) ($item['correct'][0] ?? ''))];
        } elseif ($type === CbtQuestion::TYPE_PG_KOMPLEKS) {
            $options = [];
            foreach ($item['options'] as $key => $html) {
                $processed = $this->media->processHtml((string) $html, $bank->id, $type, $rowNumber);
                if ($this->plain($processed) !== '' || str_contains($processed, '<img')) {
                    $options[$key] = $processed;
                }
            }
            $answerKey = ['correct' => array_values(array_unique(array_map('strtolower', $item['correct'])))];
        } elseif ($type === CbtQuestion::TYPE_MENJODOHKAN) {
            $rows = [];
            $cols = [];
            $rowKeyMap = [];
            $colKeyMap = [];

            foreach ($item['rows'] as $rawCode => $rawHtml) {
                $rKey = 'r'.(count($rows) + 1);
                $rowKeyMap[$rawCode] = $rKey;
                $rows[] = ['key' => $rKey, 'html' => $this->media->processHtml((string) $rawHtml, $bank->id, $type, $rowNumber)];
            }

            foreach ($item['cols'] as $rawCode => $rawHtml) {
                $cKey = 'c'.(count($cols) + 1);
                $colKeyMap[$rawCode] = $cKey;
                $cols[] = ['key' => $cKey, 'html' => $this->media->processHtml((string) $rawHtml, $bank->id, $type, $rowNumber)];
            }

            $pairs = [];
            $isMulti = false;

            foreach ($item['pairs'] as $rawLeft => $rawRights) {
                if (! isset($rowKeyMap[$rawLeft])) {
                    continue;
                }

                $mappedCols = [];
                foreach ($rawRights as $rawRight) {
                    if (isset($colKeyMap[$rawRight])) {
                        $mappedCols[] = $colKeyMap[$rawRight];
                    }
                }

                if ($mappedCols !== []) {
                    $mappedCols = array_values(array_unique($mappedCols));
                    if (count($mappedCols) > 1) {
                        $isMulti = true;
                    }
                    $pairs[$rowKeyMap[$rawLeft]] = $mappedCols;
                }
            }

            $options = [
                'model' => '1',
                'type' => $isMulti ? '1' : '2',
                'rows' => $rows,
                'cols' => $cols,
            ];
            $answerKey = ['pairs' => $pairs];
        } elseif ($type === CbtQuestion::TYPE_ISIAN) {
            $alternatives = preg_split('/[|\r\n;]+/', $this->plain((string) $item['answer_html'])) ?: [];
            $alternatives = array_values(array_filter(array_map('trim', $alternatives)));
            $exact = $alternatives[0] ?? '';

            $answerKey = [
                'exact' => $exact,
                'case_sensitive' => false,
                'alternatives' => array_slice(array_values(array_diff($alternatives, [$exact])), 0, 20),
            ];
        } else {
            $rubric = $this->media->processHtml((string) $item['answer_html'], $bank->id, CbtQuestion::TYPE_ESAI, $rowNumber);
            $answerKey = ['rubric_html' => $rubric];
        }

        return $this->finalizePreviewRow(
            $bank,
            $type,
            $rowNumber,
            $questionHtml,
            $options,
            $answerKey,
            5,
            true,
            $errors,
            $storedPaths
        );
    }

    /**
     * @param  array<string, mixed>|null  $options
     * @param  array<string, mixed>  $answerKey
     * @param  array<int, string>  $errors
     * @param  array<int, string>  $storedPaths
     * @return array<string, mixed>
     */
    private function finalizePreviewRow(
        CbtQuestionBank $bank,
        int $type,
        int $rowNumber,
        string $questionHtml,
        ?array $options,
        array $answerKey,
        int $difficulty,
        bool $isDisplayed,
        array $errors,
        array &$storedPaths
    ): array {
        $payload = [
            'question_type' => $type,
            'question_html' => $questionHtml,
            'options' => $options,
            'answer_key' => $answerKey,
            'difficulty' => $difficulty,
            'is_displayed' => $isDisplayed,
        ];

        try {
            $this->bankService->validateQuestionPayload($bank, $type, $rowNumber, $payload);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    $errors[] = $message;
                }
            }
        }

        foreach ($this->collectRowHtml($questionHtml, $options, $answerKey) as $html) {
            foreach ($this->media->collectStoragePaths($html, $bank->id) as $path) {
                $storedPaths[] = $path;
            }
        }

        return [
            'row' => $rowNumber,
            'type' => $type,
            'type_label' => self::TYPE_LABELS[$type],
            'question_html' => $questionHtml,
            'options' => $options,
            'answer_key' => $answerKey,
            'difficulty' => $difficulty,
            'is_displayed' => $isDisplayed,
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getPreview(CbtQuestionBank $bank, User $user): ?array
    {
        $preview = Cache::get($this->cacheKey($bank, $user));

        if (! is_array($preview) || (int) ($preview['bank_id'] ?? 0) !== $bank->id) {
            return null;
        }

        return $preview;
    }

    public function publish(CbtQuestionBank $bank, User $user): int
    {
        $preview = $this->getPreview($bank, $user);

        if (! $preview) {
            throw ValidationException::withMessages([
                'import' => 'Sesi pratinjau import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang berkas.',
            ]);
        }

        if (($preview['errors'] ?? []) !== []) {
            throw ValidationException::withMessages([
                'import' => 'Masih ada kesalahan pada berkas import. Perbaiki lalu unggah ulang.',
            ]);
        }

        $invalidRows = collect($preview['rows'] ?? [])
            ->filter(fn (array $row) => ($row['errors'] ?? []) !== []);

        if ($invalidRows->isNotEmpty()) {
            throw ValidationException::withMessages([
                'import' => 'Masih ada baris soal yang tidak valid. Perbaiki berkas lalu unggah ulang.',
            ]);
        }

        $created = 0;

        DB::transaction(function () use ($bank, $preview, &$created): void {
            foreach ($preview['rows'] as $row) {
                $this->bankService->storeQuestion($bank, [
                    'question_type' => $row['type'],
                    'question_html' => $row['question_html'],
                    'options' => $row['options'],
                    'answer_key' => $row['answer_key'],
                    'difficulty' => $row['difficulty'],
                    'is_displayed' => $row['is_displayed'],
                ]);

                $created++;
            }
        });

        Cache::forget($this->cacheKey($bank, $user));

        return $created;
    }

    public function forgetPreview(CbtQuestionBank $bank, User $user): void
    {
        $preview = Cache::get($this->cacheKey($bank, $user));

        if (is_array($preview)) {
            foreach ($preview['stored_paths'] ?? [] as $path) {
                $this->media->deleteFile($path);
            }
        }

        Cache::forget($this->cacheKey($bank, $user));
    }

    private function applyListValidation(Worksheet $sheet, string $range, string $formula): void
    {
        $firstCoordinate = explode(':', $range)[0];
        $validation = $sheet->getCell($firstCoordinate)->getDataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1($formula);
        $sheet->setDataValidation($range, $validation);
    }

    /**
     * @return array<int, array<int, array{column: int, path: string, url: string}>>
     */
    private function storeWorksheetDrawings(Worksheet $sheet, CbtQuestionBank $bank, string $token): array
    {
        $drawings = [];

        foreach ($sheet->getDrawingCollection() as $drawing) {
            [$column, $row] = $this->drawingCoordinates($drawing);

            if ($column === null || $row === null) {
                continue;
            }

            [$binary, $extension] = $this->drawingBinary($drawing);

            if ($binary === null || $extension === null) {
                continue;
            }

            $path = $this->media->storeBinaryImage($binary, $extension, $bank->id, "import/{$token}", "img_r{$row}_c{$column}");

            if ($path === null) {
                continue;
            }

            $drawings[$row][$column] = [
                'column' => $column,
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
            ];
        }

        return $drawings;
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function drawingCoordinates(BaseDrawing $drawing): array
    {
        try {
            [$columnLetter, $row] = Coordinate::coordinateFromString($drawing->getCoordinates());

            return [Coordinate::columnIndexFromString($columnLetter) - 1, (int) $row];
        } catch (Throwable) {
            return [null, null];
        }
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function drawingBinary(BaseDrawing $drawing): array
    {
        if ($drawing instanceof MemoryDrawing) {
            $resource = $drawing->getImageResource();

            if ($resource === null || ! function_exists('imagepng')) {
                return [null, null];
            }

            $mime = Str::lower((string) $drawing->getMimeType());
            $extension = match ($mime) {
                'image/png' => 'png',
                'image/jpeg', 'image/jpg' => 'jpg',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                default => null,
            };

            if ($extension === null) {
                return [null, null];
            }

            ob_start();

            match ($extension) {
                'png' => imagepng($resource),
                'jpg' => imagejpeg($resource),
                'gif' => imagegif($resource),
                'webp' => function_exists('imagewebp') ? imagewebp($resource) : false,
                default => false,
            };

            $binary = ob_get_clean();

            return [$binary === false || $binary === '' ? null : $binary, $extension];
        }

        if ($drawing instanceof Drawing) {
            $path = $drawing->getPath();

            if (str_starts_with($path, 'data:image/') && preg_match('#^data:image/([a-z0-9.+-]+);base64,(.+)$#is', $path, $matches)) {
                $binary = base64_decode(preg_replace('/\s+/', '', $matches[2]), true);

                return [$binary === false ? null : $binary, Str::lower($matches[1])];
            }

            if ($path === '' || ! is_file($path)) {
                return [null, null];
            }

            $binary = @file_get_contents($path);
            $extension = Str::lower($drawing->getExtension());

            if ($binary === false) {
                return [null, null];
            }

            return [$binary, $extension];
        }

        return [null, null];
    }

    private function cellValue(Worksheet $sheet, int $columnIndex, int $row): string
    {
        $coordinate = Coordinate::stringFromColumnIndex($columnIndex + 1).$row;
        $value = $sheet->getCell($coordinate)->getValue();

        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        return trim((string) $value);
    }

    /**
     * @param  array<int, string>  $cells
     */
    private function isEmptySpreadsheetRow(array $cells): bool
    {
        foreach (range(0, 10) as $index) {
            if (trim((string) ($cells[$index] ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<int, string>  $storedPaths
     * @return array<string, mixed>
     */
    private function buildPreviewRow(int $rowNumber, array $cells, CbtQuestionBank $bank, array &$storedPaths): array
    {
        $type = (int) $this->plain($cells[1] ?? '');
        $errors = [];

        if (! in_array($type, array_keys(self::TYPE_LABELS), true)) {
            return [
                'row' => $rowNumber,
                'type' => 0,
                'type_label' => 'Tidak dikenal',
                'question_html' => '',
                'options' => null,
                'answer_key' => [],
                'difficulty' => 5,
                'is_displayed' => true,
                'errors' => ['Jenis soal harus angka 1 sampai 5.'],
            ];
        }

        $questionHtml = $this->media->processHtml($cells[2] ?? '', $bank->id, $type, $rowNumber);

        if ($this->plain($questionHtml) === '' && ! str_contains($questionHtml, '<img')) {
            $errors[] = 'Teks soal tidak boleh kosong.';
        }

        [$options, $answerKey, $extraErrors] = $this->buildImportPayload($type, $cells, $bank, $rowNumber);
        $errors = array_merge($errors, $extraErrors);

        if ($this->plain($cells[9] ?? '') !== '' && ! is_numeric($this->plain($cells[9]))) {
            $errors[] = 'Kesulitan harus berupa angka 1 sampai 10.';
        }

        $difficulty = $this->plain($cells[9] ?? '') === ''
            ? 5
            : (int) max(1, min(10, (int) $this->plain($cells[9])));

        $displayValue = Str::lower($this->plain($cells[10] ?? ''));
        $isDisplayed = ! in_array($displayValue, ['0', 'tidak', 'no', 'false'], true);

        return $this->finalizePreviewRow(
            $bank,
            $type,
            $rowNumber,
            $questionHtml,
            $options,
            $answerKey,
            $difficulty,
            $isDisplayed,
            $errors,
            $storedPaths
        );
    }

    /**
     * @param  array<int, string>  $cells
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>, 2: array<int, string>}
     */
    private function buildImportPayload(int $type, array $cells, CbtQuestionBank $bank, int $rowNumber): array
    {
        $errors = [];
        $optionKeys = ['a', 'b', 'c', 'd', 'e'];

        $processedOption = function (int $index) use ($cells, $bank, $type, $rowNumber): string {
            return $this->media->processHtml($cells[$index] ?? '', $bank->id, $type, $rowNumber);
        };

        if ($type === CbtQuestion::TYPE_PG) {
            $options = [];
            $count = max(2, min(5, (int) $bank->option_count));

            for ($index = 0; $index < $count; $index++) {
                $options[$optionKeys[$index]] = $processedOption(3 + $index);
            }

            return [$options, ['correct' => Str::upper($this->plain($cells[8] ?? ''))], $errors];
        }

        if ($type === CbtQuestion::TYPE_PG_KOMPLEKS) {
            $options = [];

            for ($index = 0; $index < 5; $index++) {
                $html = $processedOption(3 + $index);

                if ($this->plain($html) !== '' || str_contains($html, '<img')) {
                    $options[] = $html;
                }
            }

            $correct = preg_split('/[,;|\s]+/', $this->plain($cells[8] ?? '')) ?: [];
            $correct = array_values(array_filter(array_map(fn ($value) => Str::lower(trim($value)), $correct)));

            return [$options, ['correct' => $correct], $errors];
        }

        if ($type === CbtQuestion::TYPE_MENJODOHKAN) {
            $rows = [];
            $cols = [];
            $pairs = [];
            $colLookup = [];

            foreach ($optionKeys as $index => $key) {
                $pairHtml = $cells[3 + $index] ?? '';

                if ($this->plain($pairHtml) === '' && ! str_contains($pairHtml, '<img')) {
                    continue;
                }

                $separator = str_contains($pairHtml, '=>') ? '=>' : (str_contains($pairHtml, '|') ? '|' : null);

                if ($separator === null) {
                    $errors[] = 'Sel opsi '.Str::upper($key).' harus berformat "kiri => kanan".';

                    continue;
                }

                [$left, $right] = array_pad(explode($separator, $pairHtml, 2), 2, '');
                $left = $this->media->processHtml($left, $bank->id, $type, $rowNumber);
                $right = $this->media->processHtml($right, $bank->id, $type, $rowNumber);

                if ($this->plain($left) === '' || $this->plain($right) === '') {
                    $errors[] = 'Pasangan pada opsi '.Str::upper($key).' tidak boleh kosong.';

                    continue;
                }

                $rowKey = 'r'.(count($rows) + 1);
                $rows[] = ['key' => $rowKey, 'html' => $left];

                $lookupKey = Str::lower($this->plain($right));

                if (! isset($colLookup[$lookupKey])) {
                    $colKey = 'c'.(count($cols) + 1);
                    $colLookup[$lookupKey] = $colKey;
                    $cols[] = ['key' => $colKey, 'html' => $right];
                }

                $pairs[$rowKey] = [$colLookup[$lookupKey]];
            }

            $settings = $this->plain($cells[8] ?? '');
            $model = preg_match('/model\s*:\s*([12])/i', $settings, $modelMatch) ? $modelMatch[1] : '1';
            $matchingType = preg_match('/type\s*:\s*([12])/i', $settings, $typeMatch) ? $typeMatch[1] : '2';

            return [
                ['model' => $model, 'type' => $matchingType, 'rows' => $rows, 'cols' => $cols],
                ['pairs' => $pairs],
                $errors,
            ];
        }

        if ($type === CbtQuestion::TYPE_ISIAN) {
            $alternatives = preg_split('/[|\r\n;]+/', $this->plain($cells[8] ?? '')) ?: [];
            $alternatives = array_values(array_filter(array_map(fn ($value) => trim($value), $alternatives)));
            $exact = $alternatives[0] ?? '';

            return [null, [
                'exact' => $exact,
                'case_sensitive' => false,
                'alternatives' => array_slice(array_values(array_diff($alternatives, [$exact])), 0, 20),
            ], $errors];
        }

        $rubric = $this->media->processHtml($cells[8] ?? '', $bank->id, CbtQuestion::TYPE_ESAI, $rowNumber);

        return [null, ['rubric_html' => $rubric], $errors];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $errors
     * @param  array<int, string>  $storedPaths
     * @return array<string, mixed>
     */
    private function finishPreview(CbtQuestionBank $bank, User $user, string $token, string $source, array $rows, array $errors, array $storedPaths): array
    {
        if ($rows === [] && $errors === []) {
            $errors[] = 'Tidak ada baris soal yang dapat dibaca dari berkas.';
        }

        $payload = [
            'token' => $token,
            'bank_id' => $bank->id,
            'user_id' => $user->id,
            'source' => $source,
            'rows' => $rows,
            'errors' => $errors,
            'stored_paths' => array_values(array_unique($storedPaths)),
            'created_at' => now()->toIso8601String(),
        ];

        Cache::put($this->cacheKey($bank, $user), $payload, now()->addMinutes(self::PREVIEW_TTL_MINUTES));

        return $payload;
    }

    private function startPreviewSession(CbtQuestionBank $bank, User $user): string
    {
        $this->forgetPreview($bank, $user);

        return Str::lower(Str::random(16));
    }

    private function cacheKey(CbtQuestionBank $bank, User $user): string
    {
        return "cbt-import-preview:{$bank->id}:{$user->id}";
    }

    private function plain(?string $html): string
    {
        $decoded = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(str_replace("\u{00A0}", ' ', $decoded));
    }

    private function innerNodeHtml(DOMDocument $dom, DOMNode $node): string
    {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $dom->saveHTML($child);
        }

        return trim($html);
    }

    /**
     * @param  array<string, mixed>|null  $options
     * @param  array<string, mixed>  $answerKey
     * @return array<int, string>
     */
    private function collectRowHtml(string $questionHtml, ?array $options, array $answerKey): array
    {
        $html = [$questionHtml];

        foreach ((array) $options as $value) {
            if (is_string($value)) {
                $html[] = $value;
            }
        }

        foreach (['rows', 'cols'] as $listKey) {
            foreach ((array) ($options[$listKey] ?? []) as $item) {
                if (is_array($item) && isset($item['html'])) {
                    $html[] = (string) $item['html'];
                }
            }
        }

        if (isset($answerKey['rubric_html']) && is_string($answerKey['rubric_html'])) {
            $html[] = $answerKey['rubric_html'];
        }

        return $html;
    }
}
