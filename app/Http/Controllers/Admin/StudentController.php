<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StudentDataSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStudentRequest;
use App\Http\Requests\Admin\UpdateStudentRequest;
use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\ImageUploadService;
use App\Services\SisEmisSyncService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function __construct(
        protected ImageUploadService $imageUploadService
    ) {}

    public function index(Request $request): View
    {
        $ctx = $this->resolveStudentFilterContext($request);
        $availableAcademicYears = $ctx['availableAcademicYears'];
        $activeYearName = $ctx['activeYearName'];
        $selectedAcademicYear = $ctx['selectedAcademicYear'];
        $classes = $ctx['classes'];
        $selectedClassId = $ctx['selectedClassId'];
        $selectedClass = $ctx['selectedClass'];
        $currentTab = $ctx['currentTab'];
        $auditFilter = $ctx['auditFilter'];
        $search = $ctx['search'];
        $perPage = $request->query('per_page', '25');

        $baseQuery = Student::query();
        if (! empty($selectedClassId)) {
            $baseQuery->where('school_class_id', $selectedClassId);
        } elseif (! empty($selectedAcademicYear)) {
            $baseQuery->forAcademicYearName($selectedAcademicYear);
        }

        $tabCounts = (clone $baseQuery)->selectRaw("
            COUNT(*) as count_semua,
            COUNT(CASE WHEN data_source = 'api' THEN 1 END) as count_api,
            COUNT(CASE WHEN data_source = 'manual' THEN 1 END) as count_manual,
            COUNT(CASE WHEN data_source = 'manual' AND last_synced_at IS NULL THEN 1 END) as count_manual_unsynced,
            COUNT(CASE WHEN data_source = 'manual' AND last_synced_at IS NOT NULL THEN 1 END) as count_manual_synced,
            COUNT(CASE WHEN data_source = 'manual' AND audit_status = 'flagged' THEN 1 END) as count_manual_flagged,
            COUNT(CASE WHEN data_source = 'manual' AND audit_status = 'verified' THEN 1 END) as count_manual_verified,
            COUNT(CASE WHEN data_source = 'import_excel' THEN 1 END) as count_import
        ")->first();

        $countInactive = Student::onlyTrashed()
            ->when(! empty($selectedClassId), fn ($q) => $q->where('school_class_id', $selectedClassId))
            ->when(empty($selectedClassId) && ! empty($selectedAcademicYear), fn ($q) => $q->forAcademicYearName($selectedAcademicYear))
            ->count();

        $query = $this->buildFilteredStudentsQuery($ctx, ['user', 'schoolClass', 'createdBy', 'auditedBy']);

        if ($perPage === 'all' || $perPage === 'semua') {
            $perPageNum = max((clone $query)->count(), 1);
        } else {
            $perPageNum = in_array((int) $perPage, [25, 50, 100], true) ? (int) $perPage : 25;
        }

        $students = $query->paginate($perPageNum)->withQueryString();
        $setting = AttendanceSetting::first() ?? new AttendanceSetting([
            'school_name' => 'SMP Negeri 1 Garuda',
            'npsn' => '20102030',
            'level' => 'SMP',
        ]);

        return view('admin.students.index', compact(
            'students',
            'classes',
            'selectedClassId',
            'selectedClass',
            'perPage',
            'search',
            'availableAcademicYears',
            'selectedAcademicYear',
            'activeYearName',
            'setting',
            'currentTab',
            'auditFilter',
            'tabCounts',
            'countInactive'
        ));
    }

    public function print(Request $request): View
    {
        $ctx = $this->resolveStudentFilterContext($request);
        $selectedAcademicYear = $ctx['selectedAcademicYear'];

        $students = $this->buildFilteredStudentsQuery($ctx, ['user', 'schoolClass.homeroomTeacher.user'])
            ->get()
            ->sortBy(fn (Student $student): string => sprintf(
                '%s|%s',
                $student->schoolClass?->name ?? 'ZZZ_Tanpa Rombel',
                $student->user?->name ?? ''
            ), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $rombelGroups = $students
            ->groupBy(fn (Student $student): int => (int) ($student->school_class_id ?? 0))
            ->map(function ($items): array {
                /** @var Student $first */
                $first = $items->first();
                $schoolClass = $first->schoolClass;
                $homeroom = $schoolClass?->homeroomTeacher;

                return [
                    'class_name' => $schoolClass?->name ?? 'Tanpa Rombel',
                    'homeroom_name' => $homeroom?->user?->name ?? '............................',
                    'homeroom_nip' => $homeroom?->nip,
                    'students' => $items->values(),
                ];
            })
            ->values();

        $setting = AttendanceSetting::with('headmasterTeacher.user')->first() ?? new AttendanceSetting([
            'school_name' => 'MIN 2 Tanggamus',
        ]);

        return view('admin.students.print', compact(
            'rombelGroups',
            'selectedAcademicYear',
            'setting'
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveStudentFilterContext(Request $request): array
    {
        $availableAcademicYears = AcademicYear::distinctYearNames();
        $activeYearName = AcademicYear::activeYearName();
        $selectedAcademicYear = (string) $request->query('academic_year', $activeYearName ?? '');
        if (empty($selectedAcademicYear) && ! empty($availableAcademicYears)) {
            $selectedAcademicYear = $availableAcademicYears[0];
        }

        $classesQuery = SchoolClass::orderBy('name');
        if (! empty($selectedAcademicYear)) {
            $classesQuery->forAcademicYearName($selectedAcademicYear);
        }
        $classes = $classesQuery->get();

        $selectedClassId = $request->query('class_id');
        $selectedClass = null;
        if (! empty($selectedClassId)) {
            $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);
            if (! $selectedClass) {
                $selectedClassId = null;
            }
        }

        return [
            'availableAcademicYears' => $availableAcademicYears,
            'activeYearName' => $activeYearName,
            'selectedAcademicYear' => $selectedAcademicYear,
            'classes' => $classes,
            'selectedClassId' => $selectedClassId,
            'selectedClass' => $selectedClass,
            'currentTab' => (string) $request->query('tab', 'semua'),
            'auditFilter' => (string) $request->query('audit_filter', 'all'),
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @param  array<int, string>  $relations
     * @return Builder<Student>
     */
    private function buildFilteredStudentsQuery(array $ctx, array $relations = []): Builder
    {
        $currentTab = $ctx['currentTab'];
        $auditFilter = $ctx['auditFilter'];
        $selectedClassId = $ctx['selectedClassId'];
        $selectedAcademicYear = $ctx['selectedAcademicYear'];
        $search = $ctx['search'];

        if ($currentTab === 'inactive') {
            $query = Student::onlyTrashed()->with($relations)->latest('deleted_at');
        } else {
            $query = Student::with($relations)->latest();
        }

        if (! empty($selectedClassId)) {
            $query->where('school_class_id', $selectedClassId);
        } elseif (! empty($selectedAcademicYear)) {
            $query->forAcademicYearName($selectedAcademicYear);
        }

        if ($currentTab === 'api') {
            $query->where('data_source', StudentDataSource::Api->value);
        } elseif ($currentTab === 'manual') {
            $query->where('data_source', StudentDataSource::Manual->value);
            if ($auditFilter === 'unsynced') {
                $query->whereNull('last_synced_at');
            } elseif ($auditFilter === 'synced') {
                $query->whereNotNull('last_synced_at');
            } elseif ($auditFilter === 'flagged') {
                $query->where('audit_status', 'flagged');
            } elseif ($auditFilter === 'verified') {
                $query->where('audit_status', 'verified');
            }
        } elseif ($currentTab === 'import_excel') {
            $query->where('data_source', StudentDataSource::ImportExcel->value);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('qr_code_identifier', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('schoolClass', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        $headers = [
            'A1' => 'No',
            'B1' => 'Nis Lokal',
            'C1' => 'NISN',
            'D1' => 'NAMA',
            'E1' => 'JENIS KELAMIN',
            'F1' => 'Tempat Lahir',
            'G1' => 'Tgl Lahir (dd-mm-yyyy)',
            'H1' => 'Password',
            'I1' => 'Alamat Siswa',
            'J1' => 'Agama',
            'K1' => 'Status Keluarga',
            'L1' => 'Anak Ke',
            'M1' => 'Nomor HP',
            'N1' => 'Sekolah Asal',
            'O1' => 'Tgl Terima',
            'P1' => 'Tingkat Awal',
            'Q1' => 'Nama Ayah',
            'R1' => 'Nama Ibu',
            'S1' => 'Pekerjaan Ayah',
            'T1' => 'Pekerjaan Ibu',
            'U1' => 'Alamat Orang Tua',
            'V1' => 'Nama Wali',
            'W1' => 'Pekerjaan Wali',
            'X1' => 'Alamat Wali',
            'Y1' => 'Kelas (Opsional)',
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '000000'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFD43B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ];
        $sheet->getStyle('A1:Y1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Sample Data Rows
        $sampleRows = [
            [
                1, '1001', '0081234561', 'Muhammad Rizki', 'L', 'Jakarta', '15-05-2010', '1001',
                'Jl. Merdeka No. 10, Jakarta', 'Islam', 'Anak Kandung', '1', '081234567891',
                'SD Negeri 01 Pagi', '15-07-2023', 'VII', 'Bambang Sudarsono', 'Siti Aminah',
                'PNS / Guru', 'Ibu Rumah Tangga', 'Jl. Merdeka No. 10, Jakarta', '', '', '', 'VII-A',
            ],
            [
                2, '1002', '0081234562', 'Nur Aini Putri', 'P', 'Bandung', '20-08-2010', '1002',
                'Jl. Asia Afrika No. 25, Bandung', 'Islam', 'Anak Kandung', '2', '081234567892',
                'SD Negeri 05 Bandung', '15-07-2023', 'VII', 'Ahmad Hidayat', 'Dewi Sartika',
                'Wiraswasta', 'Karyawan Swasta', 'Jl. Asia Afrika No. 25, Bandung', '', '', '', 'VII-A',
            ],
        ];

        $rowNum = 2;
        foreach ($sampleRows as $row) {
            $sheet->setCellValue('A'.$rowNum, $row[0]);
            $sheet->setCellValueExplicit('B'.$rowNum, (string) $row[1], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C'.$rowNum, (string) $row[2], DataType::TYPE_STRING);
            $sheet->setCellValue('D'.$rowNum, $row[3]);
            $sheet->setCellValue('E'.$rowNum, $row[4]);
            $sheet->setCellValue('F'.$rowNum, $row[5]);
            $sheet->setCellValueExplicit('G'.$rowNum, (string) $row[6], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('H'.$rowNum, (string) $row[7], DataType::TYPE_STRING);
            $sheet->setCellValue('I'.$rowNum, $row[8]);
            $sheet->setCellValue('J'.$rowNum, $row[9]);
            $sheet->setCellValue('K'.$rowNum, $row[10]);
            $sheet->setCellValueExplicit('L'.$rowNum, (string) $row[11], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('M'.$rowNum, (string) $row[12], DataType::TYPE_STRING);
            $sheet->setCellValue('N'.$rowNum, $row[13]);
            $sheet->setCellValueExplicit('O'.$rowNum, (string) $row[14], DataType::TYPE_STRING);
            $sheet->setCellValue('P'.$rowNum, $row[15]);
            $sheet->setCellValue('Q'.$rowNum, $row[16]);
            $sheet->setCellValue('R'.$rowNum, $row[17]);
            $sheet->setCellValue('S'.$rowNum, $row[18]);
            $sheet->setCellValue('T'.$rowNum, $row[19]);
            $sheet->setCellValue('U'.$rowNum, $row[20]);
            $sheet->setCellValue('V'.$rowNum, $row[21]);
            $sheet->setCellValue('W'.$rowNum, $row[22]);
            $sheet->setCellValue('X'.$rowNum, $row[23]);
            $sheet->setCellValue('Y'.$rowNum, $row[24]);
            $rowNum++;
        }

        $dataStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];
        $sheet->getStyle('A2:Y'.($rowNum - 1))->applyFromArray($dataStyle);
        $sheet->getStyle('A2:A'.($rowNum - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('E2:E'.($rowNum - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (range('A', 'Y') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'template_siswa_lengkap_'.date('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Sinkronisasi data siswa langsung dari SIS-EMIS API
     */
    public function syncFromSis(Request $request, SisEmisSyncService $syncService): RedirectResponse
    {
        $rombel = $request->input('rombel') ?: null;
        $level = $request->integer('level') ?: null;
        $targetClassId = $request->integer('school_class_id') ?: null;

        $result = $syncService->sync($rombel, $level, $targetClassId);

        if (! $result['success']) {
            return redirect()->route('admin.students.index')->with('error', $result['message']);
        }

        return redirect()->route('admin.students.index')->with('success', $result['message']);
    }

    /**
     * Endpoint Server-Sent Events (SSE) untuk streaming progres sinkronisasi siswa di halaman data siswa.
     */
    public function syncFromSisStream(Request $request, SisEmisSyncService $syncService): StreamedResponse
    {
        $rombel = $request->query('rombel') ?: null;
        $level = $request->integer('level') ?: null;
        $targetClassId = $request->integer('school_class_id') ?: null;

        return response()->stream(function () use ($rombel, $level, $targetClassId, $syncService) {
            if (session()->isStarted()) {
                session()->save();
            }

            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            $sendEvent = function (string $event, array $data): void {
                echo "event: {$event}\n";
                echo 'data: '.json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            };

            $sendEvent('log', [
                'message' => 'Koneksi streaming aktif. Mempersiapkan sinkronisasi data siswa dari SIS-EMIS...',
                'type' => 'info',
            ]);

            try {
                $syncService->sync(
                    rombel: $rombel,
                    level: $level,
                    targetClassId: $targetClassId,
                    onProgress: function (array $payload) use ($sendEvent) {
                        $event = $payload['event'] ?? 'progress';
                        $sendEvent($event, $payload);
                    }
                );
            } catch (\Throwable $e) {
                $sendEvent('error', [
                    'message' => 'Terjadi kesalahan sistem: '.$e->getMessage(),
                ]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'Format file harus berupa Excel (.xlsx, .xls) atau .csv.',
            'file.max' => 'Ukuran file maksimal adalah 5MB.',
            'school_class_id.exists' => 'Kelas yang dipilih tidak valid.',
        ]);

        $defaultClassId = $request->input('school_class_id');
        $allowUpsert = $request->boolean('upsert', true);

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (count($rows) <= 1) {
                return redirect()->route('admin.students.index')->with('error', 'File Excel kosong atau tidak memiliki data baris siswa.');
            }

            $importedCount = 0;
            $updatedCount = 0;
            $skipped = [];

            $classesCache = SchoolClass::all()->keyBy('name');

            foreach ($rows as $index => $row) {
                if ($index === 1) {
                    continue; // Skip header
                }

                $nis = trim((string) ($row['B'] ?? ''));
                $nisn = trim((string) ($row['C'] ?? ''));
                $name = trim((string) ($row['D'] ?? ''));
                $genderRaw = strtoupper(trim((string) ($row['E'] ?? 'L')));
                $gender = in_array($genderRaw, ['L', 'P']) ? $genderRaw : 'L';
                $birthPlace = trim((string) ($row['F'] ?? ''));
                $birthDateRaw = trim((string) ($row['G'] ?? ''));
                $passwordRaw = trim((string) ($row['H'] ?? ''));
                $address = trim((string) ($row['I'] ?? ''));
                $religion = trim((string) ($row['J'] ?? ''));
                $familyStatus = trim((string) ($row['K'] ?? ''));
                $childNumber = trim((string) ($row['L'] ?? ''));
                $phone = trim((string) ($row['M'] ?? ''));
                $previousSchool = trim((string) ($row['N'] ?? ''));
                $admissionDateRaw = trim((string) ($row['O'] ?? ''));
                $entryGrade = trim((string) ($row['P'] ?? ''));
                $fatherName = trim((string) ($row['Q'] ?? ''));
                $motherName = trim((string) ($row['R'] ?? ''));
                $fatherJob = trim((string) ($row['S'] ?? ''));
                $motherJob = trim((string) ($row['T'] ?? ''));
                $parentAddress = trim((string) ($row['U'] ?? ''));
                $guardianName = trim((string) ($row['V'] ?? ''));
                $guardianJob = trim((string) ($row['W'] ?? ''));
                $guardianAddress = trim((string) ($row['X'] ?? ''));
                $className = trim((string) ($row['Y'] ?? ''));

                // Skip if completely empty row
                if (empty($name) && empty($nis)) {
                    continue;
                }

                if (empty($name)) {
                    $skipped[] = "Baris $index: Nama siswa kosong.";

                    continue;
                }

                if (empty($nis)) {
                    $skipped[] = "Baris $index ($name): NIS kosong.";

                    continue;
                }

                // Determine target class
                $targetClassId = $defaultClassId;
                if (! empty($className)) {
                    if (isset($classesCache[$className])) {
                        $targetClassId = $classesCache[$className]->id;
                    } else {
                        $foundClass = SchoolClass::whereRaw('LOWER(name) = ?', [strtolower($className)])->first();
                        if ($foundClass) {
                            $targetClassId = $foundClass->id;
                            $classesCache[$className] = $foundClass;
                        }
                    }
                }

                if (empty($targetClassId)) {
                    $skipped[] = "Baris $index ($name): Kelas belum ditentukan atau tidak ditemukan.";

                    continue;
                }

                // Parse dates
                $birthDate = $this->parseDate($birthDateRaw);
                $admissionDate = $this->parseDate($admissionDateRaw);

                // Password logic: custom password or NISN fallback
                $plainPassword = ! empty($passwordRaw) ? $passwordRaw : Student::getDefaultPassword($nisn, $nis);

                // Check duplicate NIS
                $existingStudent = Student::with('user')->where('nis', $nis)->first();

                if ($existingStudent) {
                    if (! $allowUpsert) {
                        $skipped[] = "Baris $index ($name): NIS '$nis' sudah terdaftar.";

                        continue;
                    }

                    // Upsert existing student
                    DB::transaction(function () use (
                        $existingStudent, $name, $passwordRaw, $plainPassword, $targetClassId,
                        $nisn, $gender, $birthPlace, $birthDate, $phone, $address, $religion,
                        $familyStatus, $childNumber, $previousSchool, $admissionDate, $entryGrade,
                        $fatherName, $motherName, $fatherJob, $motherJob, $parentAddress,
                        $guardianName, $guardianJob, $guardianAddress
                    ) {
                        $userUpdate = ['name' => $name];
                        if (! empty($passwordRaw)) {
                            $userUpdate['password'] = Hash::make($plainPassword);
                        }
                        $existingStudent->user()->update($userUpdate);

                        $existingStudent->update([
                            'school_class_id' => $targetClassId,
                            'nisn' => ! empty($nisn) ? $nisn : $existingStudent->nisn,
                            'gender' => $gender,
                            'birth_place' => ! empty($birthPlace) ? $birthPlace : $existingStudent->birth_place,
                            'birth_date' => $birthDate ?? $existingStudent->birth_date,
                            'phone' => ! empty($phone) ? $phone : $existingStudent->phone,
                            'address' => ! empty($address) ? $address : $existingStudent->address,
                            'religion' => ! empty($religion) ? $religion : $existingStudent->religion,
                            'family_status' => ! empty($familyStatus) ? $familyStatus : $existingStudent->family_status,
                            'child_number' => ! empty($childNumber) ? $childNumber : $existingStudent->child_number,
                            'previous_school' => ! empty($previousSchool) ? $previousSchool : $existingStudent->previous_school,
                            'admission_date' => $admissionDate ?? $existingStudent->admission_date,
                            'entry_grade' => ! empty($entryGrade) ? $entryGrade : $existingStudent->entry_grade,
                            'father_name' => ! empty($fatherName) ? $fatherName : $existingStudent->father_name,
                            'mother_name' => ! empty($motherName) ? $motherName : $existingStudent->mother_name,
                            'father_job' => ! empty($fatherJob) ? $fatherJob : $existingStudent->father_job,
                            'mother_job' => ! empty($motherJob) ? $motherJob : $existingStudent->mother_job,
                            'parent_address' => ! empty($parentAddress) ? $parentAddress : $existingStudent->parent_address,
                            'guardian_name' => ! empty($guardianName) ? $guardianName : $existingStudent->guardian_name,
                            'guardian_job' => ! empty($guardianJob) ? $guardianJob : $existingStudent->guardian_job,
                            'guardian_address' => ! empty($guardianAddress) ? $guardianAddress : $existingStudent->guardian_address,
                        ]);
                    });

                    $updatedCount++;

                    continue;
                }

                // New student: build unique email
                $email = Student::generateDefaultEmail($nis);

                $qrCodeIdentifier = Student::generateUniqueQrIdentifier($nis);

                DB::transaction(function () use (
                    $name, $email, $plainPassword, $targetClassId, $nis, $nisn,
                    $qrCodeIdentifier, $gender, $birthPlace, $birthDate, $phone,
                    $address, $religion, $familyStatus, $childNumber, $previousSchool,
                    $admissionDate, $entryGrade, $fatherName, $motherName, $fatherJob,
                    $motherJob, $parentAddress, $guardianName, $guardianJob, $guardianAddress,
                    $request
                ) {
                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make($plainPassword),
                        'role' => 'siswa',
                        'is_active' => true,
                    ]);

                    Student::create([
                        'user_id' => $user->id,
                        'school_class_id' => $targetClassId,
                        'nis' => $nis,
                        'nisn' => ! empty($nisn) ? $nisn : null,
                        'qr_code_identifier' => $qrCodeIdentifier,
                        'gender' => $gender,
                        'birth_place' => ! empty($birthPlace) ? $birthPlace : null,
                        'birth_date' => $birthDate,
                        'phone' => ! empty($phone) ? $phone : null,
                        'address' => ! empty($address) ? $address : null,
                        'religion' => ! empty($religion) ? $religion : null,
                        'family_status' => ! empty($familyStatus) ? $familyStatus : null,
                        'child_number' => ! empty($childNumber) ? $childNumber : null,
                        'previous_school' => ! empty($previousSchool) ? $previousSchool : null,
                        'admission_date' => $admissionDate,
                        'entry_grade' => ! empty($entryGrade) ? $entryGrade : null,
                        'father_name' => ! empty($fatherName) ? $fatherName : null,
                        'mother_name' => ! empty($motherName) ? $motherName : null,
                        'father_job' => ! empty($fatherJob) ? $fatherJob : null,
                        'mother_job' => ! empty($motherJob) ? $motherJob : null,
                        'parent_address' => ! empty($parentAddress) ? $parentAddress : null,
                        'guardian_name' => ! empty($guardianName) ? $guardianName : null,
                        'guardian_job' => ! empty($guardianJob) ? $guardianJob : null,
                        'guardian_address' => ! empty($guardianAddress) ? $guardianAddress : null,
                        'data_source' => StudentDataSource::ImportExcel,
                        'created_by' => $request->user()?->id,
                        'audit_status' => 'pending',
                    ]);
                });

                $importedCount++;
            }

            $message = "Proses impor selesai. $importedCount siswa baru ditambahkan";
            if ($updatedCount > 0) {
                $message .= ", $updatedCount siswa diperbarui";
            }
            $message .= '.';

            if (! empty($skipped)) {
                $message .= ' '.count($skipped).' data dilewati: '.implode(', ', array_slice($skipped, 0, 3));
                if (count($skipped) > 3) {
                    $message .= ' dan '.(count($skipped) - 3).' baris lainnya.';
                }
            }

            if ($importedCount === 0 && $updatedCount === 0 && ! empty($skipped)) {
                return redirect()->route('admin.students.index')->with('error', 'Tidak ada data siswa yang berhasil diproses. '.implode(', ', array_slice($skipped, 0, 3)));
            }

            return redirect()->route('admin.students.index')->with('success', $message);
        } catch (\Throwable $e) {
            return redirect()->route('admin.students.index')->with('error', 'Gagal memproses file Excel: '.$e->getMessage());
        }
    }

    private function parseDate(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        $trimmed = trim((string) $value);
        if (empty($trimmed)) {
            return null;
        }

        if (is_numeric($trimmed)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $trimmed)->format('Y-m-d');
            } catch (\Throwable) {
            }
        }

        $formats = ['d-m-Y', 'd/m/Y', 'Y-m-d', 'Y/m/d', 'j-n-Y', 'j/n/Y'];
        foreach ($formats as $fmt) {
            try {
                $date = Carbon::createFromFormat($fmt, $trimmed);
                if ($date !== false) {
                    return $date->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        $timestamp = strtotime($trimmed);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return null;
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Email default otomatis dari NIS jika tidak diinput
        $email = ! empty($validated['email']) ? $validated['email'] : Student::generateDefaultEmail($validated['nis']);
        $plainPassword = Student::getDefaultPassword($validated['nisn'] ?? null, $validated['nis'], $validated['nik'] ?? null);

        // Generate QR code identifier permanen
        $qrCodeIdentifier = Student::generateUniqueQrIdentifier($validated['nis']);

        // Handle upload foto jika ada (otomatis dikonversi ke WebP)
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->imageUploadService->uploadAsWebp(
                $request->file('photo'),
                'students/photos',
                82,
                800,
                1000
            );
        }

        try {
            DB::transaction(function () use ($validated, $email, $plainPassword, $qrCodeIdentifier, $photoPath, $request) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $email,
                    'password' => Hash::make($plainPassword),
                    'role' => 'siswa',
                    'is_active' => true,
                ]);

                Student::create([
                    'user_id' => $user->id,
                    'school_class_id' => $validated['school_class_id'],
                    'nis' => $validated['nis'],
                    'nisn' => $validated['nisn'] ?? null,
                    'nik' => $validated['nik'] ?? null,
                    'qr_code_identifier' => $qrCodeIdentifier,
                    'gender' => $validated['gender'],
                    'birth_place' => $validated['birth_place'] ?? null,
                    'birth_date' => $validated['birth_date'] ?? null,
                    'photo' => $photoPath,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'religion' => $validated['religion'] ?? null,
                    'family_status' => $validated['family_status'] ?? null,
                    'child_number' => $validated['child_number'] ?? null,
                    'previous_school' => $validated['previous_school'] ?? null,
                    'admission_date' => $validated['admission_date'] ?? null,
                    'entry_grade' => $validated['entry_grade'] ?? null,
                    'father_name' => $validated['father_name'] ?? null,
                    'mother_name' => $validated['mother_name'] ?? null,
                    'father_job' => $validated['father_job'] ?? null,
                    'mother_job' => $validated['mother_job'] ?? null,
                    'parent_address' => $validated['parent_address'] ?? null,
                    'guardian_name' => $validated['guardian_name'] ?? null,
                    'guardian_job' => $validated['guardian_job'] ?? null,
                    'guardian_address' => $validated['guardian_address'] ?? null,
                    'data_source' => StudentDataSource::Manual,
                    'created_by' => $request->user()?->id,
                    'audit_status' => 'pending',
                    'audit_note' => $validated['audit_note'] ?? null,
                ]);
            });
        } catch (\Throwable $e) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $e;
        }

        $successMessage = "Data siswa {$validated['name']} berhasil ditambahkan. Akun login: {$email} (Password: {$plainPassword})";

        $redirectTo = $request->input('redirect_to');
        if (filled($redirectTo) && str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
            return redirect($redirectTo)->with('success', $successMessage);
        }

        return redirect()->route('admin.students.index')->with('success', $successMessage);
    }

    public function updateAuditStatus(Request $request, Student $student): RedirectResponse
    {
        $validated = $request->validate([
            'audit_status' => ['required', 'string', 'in:pending,verified,flagged'],
            'audit_note' => ['nullable', 'string', 'max:255'],
        ]);

        $student->update([
            'audit_status' => $validated['audit_status'],
            'audit_note' => $validated['audit_note'] ?? null,
            'audited_by' => $request->user()?->id,
            'audited_at' => now(),
        ]);

        return back()->with('success', 'Status audit untuk siswa '.($student->user?->name ?? 'Siswa').' berhasil diperbarui.');
    }

    /**
     * Tampilkan halaman penuh Edit Data Lengkap Siswa.
     */
    public function edit(Student $student): View
    {
        $student->load(['user', 'schoolClass.academicYear', 'createdBy', 'auditedBy']);
        $classes = SchoolClass::with('academicYear')->ordered()->get();

        return view('admin.students.edit', compact('student', 'classes'));
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $validated = $request->validated();

        $oldPhoto = $student->photo;
        $newPhotoPath = null;
        $photoPath = $oldPhoto;
        $shouldDeleteOldPhoto = false;

        if ($request->hasFile('photo')) {
            $newPhotoPath = $this->imageUploadService->uploadAsWebp(
                $request->file('photo'),
                'students/photos',
                82,
                800,
                1000
            );
            $photoPath = $newPhotoPath;
            $shouldDeleteOldPhoto = true;
        } elseif ($request->boolean('remove_photo')) {
            $photoPath = null;
            $shouldDeleteOldPhoto = true;
        }

        try {
            DB::transaction(function () use ($request, $validated, $student, $photoPath) {
                $userUpdate = [
                    'name' => $validated['name'],
                    'is_active' => (bool) $validated['is_active'],
                ];
                if (! empty($validated['email'])) {
                    $userUpdate['email'] = $validated['email'];
                }
                if (! empty($validated['password'])) {
                    $userUpdate['password'] = Hash::make($validated['password']);
                }

                if ($student->user) {
                    $student->user->update($userUpdate);
                }

                $studentUpdate = [
                    'school_class_id' => $validated['school_class_id'],
                    'nis' => $validated['nis'],
                    'nisn' => $validated['nisn'] ?? null,
                    'nik' => $validated['nik'] ?? null,
                    'gender' => $validated['gender'],
                    'birth_place' => $validated['birth_place'] ?? null,
                    'birth_date' => $validated['birth_date'] ?? null,
                    'photo' => $photoPath,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'religion' => $validated['religion'] ?? null,
                    'family_status' => $validated['family_status'] ?? null,
                    'child_number' => $validated['child_number'] ?? null,
                    'previous_school' => $validated['previous_school'] ?? null,
                    'admission_date' => $validated['admission_date'] ?? null,
                    'entry_grade' => $validated['entry_grade'] ?? null,
                    'father_name' => $validated['father_name'] ?? null,
                    'mother_name' => $validated['mother_name'] ?? null,
                    'father_job' => $validated['father_job'] ?? null,
                    'mother_job' => $validated['mother_job'] ?? null,
                    'parent_address' => $validated['parent_address'] ?? null,
                    'guardian_name' => $validated['guardian_name'] ?? null,
                    'guardian_job' => $validated['guardian_job'] ?? null,
                    'guardian_address' => $validated['guardian_address'] ?? null,
                ];

                $newAuditStatus = $validated['audit_status'] ?? $student->audit_status ?? 'pending';
                $newAuditNote = $validated['audit_note'] ?? null;
                $auditChanged = $newAuditStatus !== $student->audit_status || $newAuditNote !== $student->audit_note;

                $studentUpdate['audit_status'] = $newAuditStatus;
                $studentUpdate['audit_note'] = $newAuditNote;
                if ($auditChanged) {
                    $studentUpdate['audited_by'] = $request->user()?->id;
                    $studentUpdate['audited_at'] = now();
                }

                $student->update($studentUpdate);
            });
        } catch (\Throwable $e) {
            if ($newPhotoPath) {
                $this->imageUploadService->deleteOldFile($newPhotoPath);
            }

            throw $e;
        }

        if ($shouldDeleteOldPhoto && $oldPhoto) {
            $this->imageUploadService->deleteOldFile($oldPhoto);
        }

        return redirect()->route('admin.students.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        $studentName = $student->user?->name ?? 'Siswa';
        $student->delete();
        $student->user?->update(['is_active' => false]);

        return redirect()->route('admin.students.index')->with('success', "Siswa {$studentName} berhasil dinonaktifkan dan dipindahkan ke tab Siswa Tidak Aktif.");
    }

    public function restore(int $id): RedirectResponse
    {
        $student = Student::onlyTrashed()->findOrFail($id);
        $studentName = $student->user?->name ?? 'Siswa';

        $student->restore();
        $student->user?->update(['is_active' => true]);

        return back()->with('success', "Siswa {$studentName} berhasil diaktifkan kembali.");
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $student = Student::onlyTrashed()->findOrFail($id);
        $studentName = $student->user?->name ?? 'Siswa';

        if ($student->photo && Storage::disk('public')->exists($student->photo)) {
            Storage::disk('public')->delete($student->photo);
        }

        $user = $student->user;
        $student->forceDelete();
        if ($user) {
            $user->delete();
        }

        return back()->with('success', "Data siswa {$studentName} berhasil dihapus permanen dari sistem.");
    }

    public function resetPassword(Request $request, Student $student): RedirectResponse
    {
        $defaultPassword = Student::getDefaultPassword($student->nisn, $student->nis);
        $label = ! empty($student->nisn) ? 'NISN' : 'NIS';

        $student->user()->update([
            'password' => Hash::make($defaultPassword),
        ]);

        return back()->with('success', "Kata sandi siswa {$student->user->name} berhasil di-reset ke {$label} ({$defaultPassword}).");
    }
}
