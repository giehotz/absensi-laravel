<?php

namespace App\Services\Supervisi;

use App\Enums\SupervisiStatus;
use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\Supervisi\SupervisiAspekPenilaian;
use App\Models\Supervisi\SupervisiCoachingTemplate;
use App\Models\Supervisi\SupervisiJadwal;
use App\Models\Supervisi\SupervisiJenisPenilaian;
use App\Models\Supervisi\SupervisiSupervisor;
use App\Models\Teacher;
use App\Services\QrCodeService;
use Illuminate\Support\Collection;

class SupervisiPrintService
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
        private readonly SupervisiSignatureService $signatureService,
        private readonly SupervisiScoringService $scoringService,
        private readonly SupervisiAnalisisGlobalService $analisisService,
    ) {}

    /**
     * Siapkan payload lengkap untuk halaman pratinjau cetak dokumen supervisi.
     *
     * @return array<string, mixed>
     */
    public function buildJadwalPrintPayload(SupervisiJadwal $jadwal, bool $isPolos = false): array
    {
        $jadwal->loadMissing([
            'academicYear',
            'teacher.user',
            'supervisorTeacher.user',
            'supervisorUser',
            'schoolClass',
            'subject',
            'indikatorPmm.aspekPenilaians',
            'praObservasi',
            'dokumenAjars',
            'hasils.jenisPenilaian',
            'hasils.detailHasils.aspek',
            'fotoBuktis',
            'tindakLanjut',
            'coachingTirtas',
            'signatures',
        ]);

        $setting = AttendanceSetting::query()->with('headmasterTeacher.user')->first();
        $signatures = $this->signatureService->getSignaturesByJadwal($jadwal);
        $isFullySigned = $this->signatureService->isFullySigned($jadwal);

        $qrDataUris = [];
        foreach ($signatures as $role => $sig) {
            if ($sig && ! $isPolos) {
                $qrDataUris[$role] = $this->qrCodeService->generateDataUri(
                    route('supervisi.verifikasi', $sig->token_verifikasi),
                    130,
                    2
                );
            } else {
                $qrDataUris[$role] = null;
            }
        }

        $fokusDipilihIds = $jadwal->praObservasi?->fokus_perilaku_dipilih ?? [];
        $fokusDipilihList = ! empty($fokusDipilihIds)
            ? SupervisiAspekPenilaian::whereIn('id', $fokusDipilihIds)->orderBy('urutan')->get()
            : collect();

        $summary = $this->scoringService->recalculateJadwalSummary($jadwal);
        ['komponen' => $ringkasanKomponen, 'summary' => $ringkasanSummary, 'legend' => $kategoriSkorLegend] = $this->buildRingkasanNilai($jadwal);

        return [
            'jadwal' => $jadwal,
            'setting' => $setting,
            'signatures' => $signatures,
            'qrDataUris' => $qrDataUris,
            'isFullySigned' => $isFullySigned,
            'isDraft' => ! $isFullySigned && ! $isPolos,
            'isPolos' => $isPolos,
            'fokusDipilihList' => $fokusDipilihList,
            'summary' => $summary,
            'ringkasanKomponen' => $ringkasanKomponen,
            'ringkasanSummary' => $ringkasanSummary,
            'kategoriSkorLegend' => $kategoriSkorLegend,
            'tirtaTemplates' => SupervisiCoachingTemplate::forAllStages(),
            'kotaMadrasah' => $setting?->school_district ?: ($setting?->school_city ?: 'Madrasah'),
            'namaKepala' => $setting?->headmasterTeacher?->user?->name
                ?? $setting?->card_principal_name
                ?? 'Kepala Madrasah',
            'nipKepala' => $setting?->headmasterTeacher?->nip
                ?? $setting?->card_principal_nip
                ?? '-',
        ];
    }

    /**
     * Susun ringkasan nilai berdasarkan Master Instrumen & Aspek Penilaian yang berlaku pada jadwal.
     *
     * @return array{
     *     komponen: Collection<int, array<string, mixed>>,
     *     summary: array{total_skor: int, skor_maksimal: int, nilai_akhir: float, ketercapaian: string},
     *     legend: array<int, array{label: string, range: string, bg: string, color: string}>
     * }
     */
    private function buildRingkasanNilai(SupervisiJadwal $jadwal): array
    {
        $masterJenisList = SupervisiJenisPenilaian::with('aspekPenilaians')
            ->active()
            ->orderByRaw("CASE kategori_supervisi WHEN 'perangkat_ajar' THEN 1 WHEN 'observasi_kelas_pmm' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        if ($jadwal->isKurmer()) {
            $filteredJenis = $masterJenisList->filter(
                fn (SupervisiJenisPenilaian $jenis): bool => $jenis->kategori_supervisi === SupervisiJenisPenilaian::KATEGORI_PERANGKAT_AJAR
                    || (int) $jenis->id === (int) $jadwal->indikator_pmm_id
            )->values();
        } else {
            $filteredJenis = $masterJenisList->filter(
                fn (SupervisiJenisPenilaian $jenis): bool => $jenis->kategori_supervisi === SupervisiJenisPenilaian::KATEGORI_REGULER
            )->values();
        }

        $coveredIds = $filteredJenis->pluck('id')->all();
        foreach ($jadwal->hasils as $hasil) {
            if ($hasil->jenisPenilaian && ! in_array($hasil->jenis_penilaian_id, $coveredIds, true) && $hasil->detailHasils->isNotEmpty()) {
                $hasil->jenisPenilaian->loadMissing('aspekPenilaians');
                $filteredJenis->push($hasil->jenisPenilaian);
                $coveredIds[] = $hasil->jenis_penilaian_id;
            }
        }

        $hasilsByJenis = $jadwal->hasils->keyBy('jenis_penilaian_id');
        $totalSkor = 0;
        $totalMaksimal = 0;

        $komponen = $filteredJenis->values()->map(function (SupervisiJenisPenilaian $jenis, int $index) use ($hasilsByJenis, &$totalSkor, &$totalMaksimal): array {
            $hasil = $hasilsByJenis->get($jenis->id);
            $skorDiperoleh = $hasil ? (int) $hasil->total_skor : 0;

            $skorMaksimal = $jenis->aspekPenilaians->sum(
                fn (SupervisiAspekPenilaian $aspek): int => $this->scoringService->aspectMaxScore($aspek, $jenis)
            );
            if ($skorMaksimal === 0 && $hasil) {
                $skorMaksimal = (int) $hasil->skor_maksimal;
            }

            $persentase = $skorMaksimal > 0 ? round(($skorDiperoleh / $skorMaksimal) * 100, 2) : 0.0;
            $totalSkor += $skorDiperoleh;
            $totalMaksimal += $skorMaksimal;

            return [
                'tahap_no' => $index + 1,
                'label' => 'Tahap '.($index + 1).': '.$jenis->nama,
                'skor' => $skorDiperoleh,
                'skor_maksimal' => $skorMaksimal,
                'persentase' => $persentase,
            ];
        });

        $nilaiAkhir = $totalMaksimal > 0 ? round(($totalSkor / $totalMaksimal) * 100, 2) : 0.0;
        $ketercapaian = $totalMaksimal > 0 ? $this->scoringService->predikat($nilaiAkhir) : 'Kurang';

        $legend = [
            ['label' => 'Baik Sekali', 'range' => '86-100%', 'bg' => '#198754', 'color' => '#ffffff'],
            ['label' => 'Baik', 'range' => '70-85%', 'bg' => '#0891b2', 'color' => '#ffffff'],
            ['label' => 'Cukup', 'range' => '55-69%', 'bg' => '#eab308', 'color' => '#111827'],
            ['label' => 'Kurang', 'range' => '0-54%', 'bg' => '#dc3545', 'color' => '#ffffff'],
        ];

        return [
            'komponen' => $komponen,
            'summary' => [
                'total_skor' => $totalSkor,
                'skor_maksimal' => $totalMaksimal,
                'nilai_akhir' => $nilaiAkhir,
                'ketercapaian' => $ketercapaian,
            ],
            'legend' => $legend,
        ];
    }

    /**
     * Siapkan payload cetak 1 file PDF kolektif seluruh hasil supervisi berdasarkan Master Instrumen.
     *
     * @return array<string, mixed>
     */
    public function buildInstrumentRekapPayload(
        string $selectedYearId,
        string $selectedKategori,
        ?int $selectedJenisId,
        string $selectedStatus,
        string $backUrl
    ): array {
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();

        $masterJenisList = SupervisiJenisPenilaian::with('aspekPenilaians')
            ->active()
            ->orderByRaw("CASE kategori_supervisi WHEN 'reguler' THEN 1 WHEN 'perangkat_ajar' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        $targetInstruments = $masterJenisList
            ->when(
                $selectedKategori !== 'all' && $selectedKategori !== '',
                fn (Collection $col): Collection => $col->where('kategori_supervisi', $selectedKategori)
            )
            ->when(
                $selectedJenisId !== null && $selectedJenisId > 0,
                fn (Collection $col): Collection => $col->where('id', $selectedJenisId)
            )
            ->values();

        $targetJenisIds = $targetInstruments->pluck('id')->all();

        $jadwals = SupervisiJadwal::with([
            'academicYear',
            'teacher.user',
            'supervisorTeacher.user',
            'supervisorUser',
            'schoolClass',
            'subject',
            'indikatorPmm',
            'hasils.jenisPenilaian',
            'hasils.detailHasils',
        ])
            ->whereHas('hasils', function ($query) use ($targetJenisIds): void {
                if (! empty($targetJenisIds)) {
                    $query->whereIn('jenis_penilaian_id', $targetJenisIds);
                }
            })
            ->when(
                $selectedYearId !== 'all' && $selectedYearId !== '',
                fn ($q) => $q->where('academic_year_id', (int) $selectedYearId)
            )
            ->when(
                $selectedStatus !== 'all' && $selectedStatus !== '',
                fn ($q) => $q->where('status', $selectedStatus)
            )
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $predikatStats = [
            'Baik Sekali' => ['range' => '86-100%', 'count' => 0],
            'Baik' => ['range' => '70-85%', 'count' => 0],
            'Cukup' => ['range' => '55-69%', 'count' => 0],
            'Kurang' => ['range' => '0-54%', 'count' => 0],
        ];

        $matrixRows = $jadwals->map(function (SupervisiJadwal $jadwal) use ($targetInstruments, &$predikatStats): array {
            $hasilsByJenis = $jadwal->hasils->keyBy('jenis_penilaian_id');
            $nilaiPerJenis = [];
            $filteredTotalSkor = 0;
            $filteredMaxSkor = 0;

            foreach ($targetInstruments as $instrument) {
                $hasil = $hasilsByJenis->get($instrument->id);
                if ($hasil && (int) $hasil->skor_maksimal > 0) {
                    $nilaiPerJenis[$instrument->id] = (float) $hasil->nilai_akhir;
                    $filteredTotalSkor += (int) $hasil->total_skor;
                    $filteredMaxSkor += (int) $hasil->skor_maksimal;
                } else {
                    $nilaiPerJenis[$instrument->id] = null;
                }
            }

            $rowNilai = $filteredMaxSkor > 0
                ? round(($filteredTotalSkor / $filteredMaxSkor) * 100, 2)
                : (float) ($jadwal->nilai_akhir ?? 0);

            $rowPredikat = $filteredMaxSkor > 0
                ? $this->scoringService->predikat($rowNilai)
                : ($jadwal->ketercapaian ?: $this->scoringService->predikat($rowNilai));

            if (isset($predikatStats[$rowPredikat])) {
                $predikatStats[$rowPredikat]['count']++;
            }

            return [
                'jadwal' => $jadwal,
                'nilai_per_jenis' => $nilaiPerJenis,
                'nilai_akhir' => $rowNilai,
                'ketercapaian' => $rowPredikat,
            ];
        })->values();

        $instrumentSections = $targetInstruments->map(function (SupervisiJenisPenilaian $jenis) use ($jadwals): ?array {
            $rows = $jadwals->map(function (SupervisiJadwal $jadwal) use ($jenis): ?array {
                $hasil = $jadwal->hasils->firstWhere('jenis_penilaian_id', $jenis->id);
                if (! $hasil || $hasil->detailHasils->isEmpty()) {
                    return null;
                }

                return [
                    'jadwal' => $jadwal,
                    'hasil' => $hasil,
                    'detailsByAspek' => $hasil->detailHasils->keyBy('aspek_id'),
                ];
            })->filter()->values();

            if ($rows->isEmpty()) {
                return null;
            }

            $avgNilai = round((float) $rows->avg(fn (array $r): float => (float) $r['hasil']->nilai_akhir), 2);

            return [
                'jenis' => $jenis,
                'rows' => $rows,
                'avgNilai' => $avgNilai,
                'avgPredikat' => $this->scoringService->predikat($avgNilai),
            ];
        })->filter()->values();

        $totalGuru = $matrixRows->pluck('jadwal.teacher_id')->unique()->count();
        $totalJadwal = $matrixRows->count();
        $rataRata = $totalJadwal > 0
            ? round((float) $matrixRows->avg('nilai_akhir'), 2)
            : 0.0;

        $setting = AttendanceSetting::query()->with('headmasterTeacher.user')->first();
        $selectedYear = $selectedYearId !== 'all' && $selectedYearId !== ''
            ? $academicYears->firstWhere('id', (int) $selectedYearId)
            : null;
        $selectedJenis = $selectedJenisId ? $masterJenisList->firstWhere('id', $selectedJenisId) : null;

        return [
            'academicYears' => $academicYears,
            'masterJenisList' => $masterJenisList,
            'targetInstruments' => $targetInstruments,
            'matrixRows' => $matrixRows,
            'instrumentSections' => $instrumentSections,
            'predikatStats' => $predikatStats,
            'totalGuru' => $totalGuru,
            'totalJadwal' => $totalJadwal,
            'rataRata' => $rataRata,
            'rataRataPredikat' => $totalJadwal > 0 ? $this->scoringService->predikat($rataRata) : '-',
            'selectedYearId' => $selectedYearId,
            'selectedKategori' => $selectedKategori,
            'selectedJenisId' => $selectedJenisId ?? 'all',
            'selectedStatus' => $selectedStatus,
            'selectedYearLabel' => $selectedYear ? "{$selectedYear->name} (".ucfirst($selectedYear->semester).')' : 'Semua Tahun Ajaran',
            'selectedJenisLabel' => $selectedJenis ? "{$selectedJenis->kode} — {$selectedJenis->nama}" : match ($selectedKategori) {
                SupervisiJenisPenilaian::KATEGORI_REGULER => 'Semua Instrumen Reguler',
                SupervisiJenisPenilaian::KATEGORI_OBSERVASI_PMM => 'Semua Indikator Observasi PMM',
                SupervisiJenisPenilaian::KATEGORI_PERANGKAT_AJAR => 'Semua Telaah Perangkat Ajar',
                default => 'Semua Instrumen Penilaian',
            },
            'statusOptions' => SupervisiStatus::cases(),
            'setting' => $setting,
            'kotaMadrasah' => $setting?->school_district ?: ($setting?->school_city ?: 'Madrasah'),
            'namaKepala' => $setting?->headmasterTeacher?->user?->name
                ?? $setting?->card_principal_name
                ?? 'Kepala Madrasah',
            'nipKepala' => $setting?->headmasterTeacher?->nip
                ?? $setting?->card_principal_nip
                ?? '-',
            'backUrl' => $backUrl,
        ];
    }

    /**
     * Siapkan payload PDF Level 1: Rincian lengkap 1 Form/Instrumen pada 1 jadwal.
     *
     * @return array<string, mixed>
     */
    public function buildSingleInstrumentPrintPayload(
        SupervisiJadwal $jadwal,
        SupervisiJenisPenilaian $jenis,
        bool $isPolos = false
    ): array {
        $payload = $this->buildJadwalPrintPayload($jadwal, $isPolos);
        $jenis->loadMissing('aspekPenilaians');
        $hasil = $jadwal->hasils->firstWhere('jenis_penilaian_id', $jenis->id);
        $detailsByAspek = $hasil ? $hasil->detailHasils->keyBy('aspek_id') : collect();

        $skorMaksimal = (int) $jenis->aspekPenilaians->sum(
            fn (SupervisiAspekPenilaian $aspek): int => $this->scoringService->aspectMaxScore($aspek, $jenis)
        );
        $totalSkor = $hasil ? (int) $hasil->total_skor : 0;
        $nilaiAkhir = $skorMaksimal > 0 ? round(($totalSkor / $skorMaksimal) * 100, 2) : 0.0;

        return [
            ...$payload,
            'jenis' => $jenis,
            'hasil' => $hasil,
            'detailsByAspek' => $detailsByAspek,
            'instrumentSkor' => $totalSkor,
            'instrumentMaks' => $skorMaksimal,
            'instrumentNilai' => $nilaiAkhir,
            'instrumentPredikat' => $hasil && $skorMaksimal > 0 ? $this->scoringService->predikat($nilaiAkhir) : 'Belum Dinilai',
        ];
    }

    /**
     * Siapkan payload PDF Level 3: Portofolio Lengkap 14 Form (81 aspek) untuk 1 Guru dalam 1 Semester / 1 Tahun Pelajaran.
     *
     * @return array<string, mixed>
     */
    public function buildTeacherPortfolioPrintPayload(
        Teacher $teacher,
        ?AcademicYear $referenceYear,
        string $scope = 'semester',
        bool $isPolos = false
    ): array {
        $teacher->loadMissing('user');
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $setting = AttendanceSetting::query()->with('headmasterTeacher.user')->first();

        $portfolio = $referenceYear
            ? $this->scoringService->buildTeacherSemesterPortfolio($teacher, $referenceYear, $scope)
            : [
                'teacher' => $teacher,
                'referenceYear' => null,
                'scope' => $scope,
                'periodLabel' => '-',
                'forms' => collect(),
                'doneCount' => 0,
                'partialCount' => 0,
                'totalForms' => 0,
                'totalSkor' => 0,
                'skorMaksimal' => 0,
                'nilaiAkhir' => 0.0,
                'ketercapaian' => 'Belum Dinilai',
            ];

        return [
            ...$portfolio,
            'academicYears' => $academicYears,
            'setting' => $setting,
            'isPolos' => $isPolos,
            'kotaMadrasah' => $setting?->school_district ?: ($setting?->school_city ?: 'Madrasah'),
            'namaKepala' => $setting?->headmasterTeacher?->user?->name
                ?? $setting?->card_principal_name
                ?? 'Kepala Madrasah',
            'nipKepala' => $setting?->headmasterTeacher?->nip
                ?? $setting?->card_principal_nip
                ?? '-',
        ];
    }

    /**
     * Siapkan payload Level 4 (Kemenag): Dokumen Program Perencanaan & Laporan Supervisi Format Bab III C SK 6334/2021.
     *
     * @return array<string, mixed>
     */
    public function buildBab3cReportPayload(
        string $selectedYearId,
        string $backUrl,
        bool $isPolos = false,
        string $orientation = 'portrait'
    ): array {
        $orientation = $orientation === 'landscape' ? 'landscape' : 'portrait';
        $selectedYearId = $selectedYearId !== '' ? $selectedYearId : 'all';

        $academicYears = AcademicYear::query()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        if ($selectedYearId !== 'all') {
            $requestedYear = ctype_digit($selectedYearId)
                ? AcademicYear::find((int) $selectedYearId)
                : null;

            if (! $requestedYear) {
                $selectedYearId = 'all';
            }
        }

        $academicYear = $selectedYearId !== 'all'
            ? AcademicYear::find((int) $selectedYearId)
            : (AcademicYear::activeSemester() ?? $academicYears->first());

        $jadwals = SupervisiJadwal::with([
            'academicYear',
            'teacher.user',
            'supervisorTeacher.user',
            'supervisorUser',
            'schoolClass',
            'subject',
            'tindakLanjut',
            'coachingTirtas',
        ])
            ->withCount(['fotoBuktis', 'signatures'])
            ->when($selectedYearId !== 'all', fn ($q) => $q->where('academic_year_id', (int) $selectedYearId))
            ->where('status', '!=', SupervisiStatus::Batal->value)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();

        $setting = AttendanceSetting::query()->with('headmasterTeacher.user')->first();

        $instrumen = SupervisiJenisPenilaian::query()
            ->active()
            ->orderBy('kategori_supervisi')
            ->orderBy('kode')
            ->get();

        $analysis = null;
        $supervisors = collect();

        if ($academicYear) {
            $globalAnalysis = $this->analisisService->buildGlobalAnalysis($academicYear, 'semester', 'all');
            $supervisors = $globalAnalysis['supervisors'];

            $analysisJadwals = $selectedYearId === 'all'
                ? $jadwals->where('academic_year_id', $academicYear->id)
                : $jadwals;

            $scheduledTeacherIds = $analysisJadwals
                ->pluck('teacher_id')
                ->map(fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            $teacherRows = collect($globalAnalysis['teacher_matrix'])
                ->whereIn('teacher_id', $scheduledTeacherIds)
                ->values();

            $clusters = collect($globalAnalysis['clusters'])
                ->map(fn (array $items): array => collect($items)
                    ->whereIn('teacher_id', $scheduledTeacherIds)
                    ->values()
                    ->all())
                ->all();

            $distributionCounts = [
                'Baik Sekali' => 0,
                'Baik' => 0,
                'Cukup' => 0,
                'Kurang' => 0,
                'Belum Dinilai' => 0,
            ];

            foreach ($teacherRows as $row) {
                $predikat = (string) ($row['predikat'] ?? 'Belum Dinilai');
                if (! array_key_exists($predikat, $distributionCounts)) {
                    $predikat = 'Belum Dinilai';
                }
                $distributionCounts[$predikat]++;
            }

            $totalTeachers = $teacherRows->count();
            $scoredRows = $teacherRows->filter(fn (array $row): bool => $row['nilai_akhir'] !== null);
            $supervisedCount = $scoredRows->count();
            $avgScore = $supervisedCount > 0 ? round((float) $scoredRows->avg('nilai_akhir'), 2) : 0.0;
            $avgPredikat = $supervisedCount > 0 ? $this->scoringService->predikat($avgScore) : 'Belum Dinilai';
            $goodOrBetterCount = $distributionCounts['Baik Sekali'] + $distributionCounts['Baik'];

            $distribution = [];
            foreach ($distributionCounts as $label => $count) {
                $distribution[$label] = [
                    'label' => $label,
                    'count' => $count,
                    'percent' => $totalTeachers > 0 ? round(($count / $totalTeachers) * 100, 1) : 0.0,
                ];
            }

            $analysis = [
                'period_label' => $globalAnalysis['period_label'],
                'scope' => $globalAnalysis['scope'],
                'kategori' => $globalAnalysis['kategori'],
                'kpi' => [
                    'total_teachers' => $totalTeachers,
                    'supervised_teachers' => $supervisedCount,
                    'completion_rate' => $totalTeachers > 0 ? round(($supervisedCount / $totalTeachers) * 100, 1) : 0.0,
                    'avg_score' => $avgScore,
                    'avg_predikat' => $avgPredikat,
                    'good_or_better_count' => $goodOrBetterCount,
                    'good_or_better_rate' => $supervisedCount > 0 ? round(($goodOrBetterCount / $supervisedCount) * 100, 1) : 0.0,
                    'coaching_done_count' => $teacherRows->where('coaching_done', true)->count(),
                    'signature_complete_count' => $teacherRows->where('signature_complete', true)->count(),
                    'date_range_label' => $globalAnalysis['kpi']['date_range_label'],
                    'dominant_teknik' => $globalAnalysis['kpi']['dominant_teknik'],
                ],
                'distribution' => $distribution,
                'aspect_analysis' => $globalAnalysis['aspect_analysis'],
                'teacher_matrix' => $teacherRows->all(),
                'clusters' => $clusters,
                'default_conclusion' => $this->analisisService->buildDefaultConclusion(
                    $supervisedCount,
                    $totalTeachers,
                    $avgScore,
                    $avgPredikat,
                    $globalAnalysis['aspect_analysis']['top_weakest'],
                    count($clusters['pembinaan_khusus'] ?? [])
                ),
                'supervisors' => $supervisors,
            ];
        } else {
            $supervisors = SupervisiSupervisor::with('teacher.user')
                ->active()
                ->orderBy('id')
                ->get();
        }

        $scoredJadwals = $jadwals->whereNotNull('nilai_akhir');
        $koordinator = $supervisors->first(
            fn (SupervisiSupervisor $supervisor): bool => str_contains(
                mb_strtolower((string) $supervisor->jabatan),
                'koordinator'
            )
        ) ?? $supervisors->first();

        $statusCounts = $jadwals
            ->groupBy(fn (SupervisiJadwal $jadwal): string => $jadwal->statusEnum()->label())
            ->map(fn (Collection $items): int => $items->count())
            ->all();

        $teknikCounts = $jadwals
            ->groupBy(fn (SupervisiJadwal $jadwal): string => (string) ($jadwal->teknik_supervisi ?? 'lainnya'))
            ->map(fn (Collection $items): int => $items->count())
            ->all();

        $pendekatanCounts = $jadwals
            ->groupBy(fn (SupervisiJadwal $jadwal): string => (string) ($jadwal->pendekatan ?? 'lainnya'))
            ->map(fn (Collection $items): int => $items->count())
            ->all();

        return [
            'title' => 'Program Perencanaan & Laporan Pelaksanaan Supervisi Pembelajaran (Bab III C)',
            'academicYear' => $academicYear,
            'academicYears' => $academicYears,
            'selectedYearId' => $selectedYearId,
            'isAllYears' => $selectedYearId === 'all',
            'jadwals' => $jadwals,
            'supervisors' => $supervisors,
            'instrumen' => $instrumen,
            'setting' => $setting,
            'backUrl' => $backUrl,
            'isPolos' => $isPolos,
            'orientation' => $orientation,
            'analysis' => $analysis,
            'stats' => [
                'total_jadwal' => $jadwals->count(),
                'total_guru' => $jadwals->pluck('teacher_id')->unique()->count(),
                'total_supervisor' => $supervisors->count(),
                'selesai' => $jadwals->where('status', SupervisiStatus::Selesai->value)->count(),
                'belum_selesai' => $jadwals->whereNotIn('status', [SupervisiStatus::Selesai->value, SupervisiStatus::Batal->value])->count(),
                'rata_nilai' => $scoredJadwals->isNotEmpty() ? round((float) $scoredJadwals->avg('nilai_akhir'), 2) : 0.0,
                'coaching_count' => $jadwals->filter(fn (SupervisiJadwal $jadwal): bool => $jadwal->coachingTirtas->isNotEmpty())->count(),
                'foto_count' => (int) $jadwals->sum('foto_buktis_count'),
                'signature_count' => (int) $jadwals->sum('signatures_count'),
                'status_counts' => $statusCounts,
                'teknik_counts' => $teknikCounts,
                'pendekatan_counts' => $pendekatanCounts,
            ],
            'pendekatanOptions' => SupervisiJadwal::PENDEKATAN_OPTIONS,
            'teknikOptions' => SupervisiJadwal::TEKNIK_OPTIONS,
            'kotaMadrasah' => $setting?->school_district ?: ($setting?->school_city ?: 'Madrasah'),
            'namaKepala' => $setting?->headmasterTeacher?->user?->name
                ?? $setting?->card_principal_name
                ?? 'Kepala Madrasah',
            'nipKepala' => $setting?->headmasterTeacher?->nip
                ?? $setting?->card_principal_nip
                ?? '-',
            'namaKoordinator' => $koordinator?->teacher?->user?->name ?? 'Koordinator Tim Supervisi',
            'nipKoordinator' => $koordinator?->teacher?->nip ?: '-',
        ];
    }
}
