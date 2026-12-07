<?php

namespace App\Services\Supervisi;

use App\Enums\SupervisiStatus;
use App\Models\AcademicYear;
use App\Models\Supervisi\SupervisiAspekPenilaian;
use App\Models\Supervisi\SupervisiDetailHasil;
use App\Models\Supervisi\SupervisiHasil;
use App\Models\Supervisi\SupervisiJadwal;
use App\Models\Supervisi\SupervisiJenisPenilaian;
use App\Models\Supervisi\SupervisiSupervisor;
use App\Models\Teacher;

class SupervisiAnalisisGlobalService
{
    public function __construct(
        private readonly SupervisiScoringService $scoringService,
    ) {}

    /**
     * Hitung seluruh 5 blok analitik global dalam 4 query batch (bebas N+1).
     *
     * @return array<string, mixed>
     */
    public function buildGlobalAnalysis(
        AcademicYear $referenceYear,
        string $scope = 'semester',
        string $kategori = 'all',
        ?int $supervisorTeacherId = null
    ): array {
        $scope = $scope === 'tahun' ? 'tahun' : 'semester';
        $kategori = in_array($kategori, ['all', 'pmm_reguler', 'kma_6334'], true) ? $kategori : 'all';
        $yearIds = $this->scoringService->resolvePeriodYearIds($referenceYear, $scope);

        // Query 1: Seluruh guru sasaran aktif (denominator keterlaksanaan & matriks lengkap)
        $teachers = Teacher::with('user')
            ->excludeKepala()
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy(fn (Teacher $t): string => $t->user?->name ?? '')
            ->values();

        // Query 2: Seluruh jadwal non-batal pada periode & filter + eager load hasil & status tindak lanjut
        $jadwals = SupervisiJadwal::query()
            ->with([
                'teacher.user',
                'supervisorTeacher.user',
                'supervisorUser',
                'schoolClass',
                'subject',
                'hasils.jenisPenilaian',
                'coachingTirtas',
                'tindakLanjut',
                'signatures',
            ])
            ->whereIn('academic_year_id', $yearIds)
            ->where('status', '!=', SupervisiStatus::Batal->value)
            ->when($supervisorTeacherId, fn ($q) => $q->where('supervisor_teacher_id', $supervisorTeacherId))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        // Filter kategori jenis penilaian yang diikutkan dalam perhitungan
        $matchesKategori = static function (?SupervisiJenisPenilaian $jenis) use ($kategori): bool {
            if (! $jenis) {
                return false;
            }
            if ($kategori === 'kma_6334') {
                return $jenis->kategori_supervisi === SupervisiJenisPenilaian::KATEGORI_KMA_6334;
            }
            if ($kategori === 'pmm_reguler') {
                return $jenis->kategori_supervisi !== SupervisiJenisPenilaian::KATEGORI_KMA_6334;
            }

            return true;
        };

        // Tie-breaker multi-jadwal: untuk tiap (teacher_id, jenis_penilaian_id) ambil jadwal terbaru yang sudah dinilai
        $pickedHasilsByTeacher = [];
        $pickedHasilIds = [];
        $latestJadwalByTeacher = [];
        $coachingDoneTeacherIds = [];
        $signatureCompleteTeacherIds = [];
        $teknikCounts = [];
        $minDate = null;
        $maxDate = null;

        foreach ($jadwals as $jadwal) {
            $tid = (int) $jadwal->teacher_id;
            if (! isset($latestJadwalByTeacher[$tid])) {
                $latestJadwalByTeacher[$tid] = $jadwal;
            }

            if ($jadwal->tanggal) {
                if ($minDate === null || $jadwal->tanggal->lt($minDate)) {
                    $minDate = $jadwal->tanggal->copy();
                }
                if ($maxDate === null || $jadwal->tanggal->gt($maxDate)) {
                    $maxDate = $jadwal->tanggal->copy();
                }
            }

            if ($jadwal->teknik_supervisi) {
                $teknikCounts[$jadwal->teknik_supervisi] = ($teknikCounts[$jadwal->teknik_supervisi] ?? 0) + 1;
            }

            if ($jadwal->coachingTirtas->isNotEmpty() || $jadwal->tindakLanjut !== null) {
                $coachingDoneTeacherIds[$tid] = true;
            }

            $rolesSigned = $jadwal->signatures->pluck('role')->unique()->all();
            if (in_array('supervisor', $rolesSigned, true) && in_array('guru', $rolesSigned, true)) {
                $signatureCompleteTeacherIds[$tid] = true;
            }

            foreach ($jadwal->hasils as $hasil) {
                if (! $matchesKategori($hasil->jenisPenilaian)) {
                    continue;
                }
                if ((int) $hasil->total_skor <= 0 && (float) $hasil->nilai_akhir <= 0) {
                    continue;
                }

                $jid = (int) $hasil->jenis_penilaian_id;
                if (! isset($pickedHasilsByTeacher[$tid][$jid])) {
                    $pickedHasilsByTeacher[$tid][$jid] = $hasil;
                    $pickedHasilIds[] = (int) $hasil->id;
                }
            }
        }

        // Query 3: Agregasi capaian per aspek (GROUP BY aspek_id)
        $aspectAnalysis = $this->buildAspectAnalysis($pickedHasilIds);

        // Query 4: Daftar SK Tim Supervisor aktif
        $supervisors = SupervisiSupervisor::with('teacher.user')
            ->active()
            ->orderBy('id')
            ->get();

        // Bangun Blok 4: Matriks Rekap Global Semua Guru
        $teacherMatrix = [];
        $distributionCounts = [
            'Baik Sekali' => 0,
            'Baik' => 0,
            'Cukup' => 0,
            'Kurang' => 0,
            'Belum Dinilai' => 0,
        ];
        $clusters = [
            'pengayaan' => [],
            'pendampingan' => [],
            'pembinaan_khusus' => [],
            'belum_dinilai' => [],
        ];

        $scoredTeacherValues = [];

        foreach ($teachers as $teacher) {
            $tid = (int) $teacher->id;
            $pickedMap = $pickedHasilsByTeacher[$tid] ?? [];
            $latestJadwal = $latestJadwalByTeacher[$tid] ?? null;

            $compBuckets = [
                'perencanaan' => [],
                'pelaksanaan' => [],
                'penilaian' => [],
            ];
            $allScores = [];

            foreach ($pickedMap as $hasil) {
                /** @var SupervisiHasil $hasil */
                $nilai = (float) $hasil->nilai_akhir;
                $allScores[] = $nilai;

                $group = $this->resolveKomponenGroup($hasil->jenisPenilaian);
                if ($group === 'perencanaan') {
                    $compBuckets['perencanaan'][] = $nilai;
                } elseif ($group === 'pelaksanaan' || $group === 'pmm') {
                    $compBuckets['pelaksanaan'][] = $nilai;
                } elseif ($group === 'penilaian') {
                    $compBuckets['penilaian'][] = $nilai;
                }
            }

            $avgPerencanaan = ! empty($compBuckets['perencanaan']) ? round(array_sum($compBuckets['perencanaan']) / count($compBuckets['perencanaan']), 2) : null;
            $avgPelaksanaan = ! empty($compBuckets['pelaksanaan']) ? round(array_sum($compBuckets['pelaksanaan']) / count($compBuckets['pelaksanaan']), 2) : null;
            $avgPenilaian = ! empty($compBuckets['penilaian']) ? round(array_sum($compBuckets['penilaian']) / count($compBuckets['penilaian']), 2) : null;
            $nilaiAkhir = ! empty($allScores) ? round(array_sum($allScores) / count($allScores), 2) : null;

            $predikat = $nilaiAkhir !== null ? $this->scoringService->predikat($nilaiAkhir) : 'Belum Dinilai';
            $distributionCounts[$predikat]++;

            if ($nilaiAkhir !== null) {
                $scoredTeacherValues[] = $nilaiAkhir;
                if ($nilaiAkhir >= 86) {
                    $clusters['pengayaan'][] = [
                        'teacher_id' => $tid,
                        'name' => $teacher->user?->name ?? '-',
                        'nilai' => $nilaiAkhir,
                        'predikat' => $predikat,
                    ];
                } elseif ($nilaiAkhir >= 70) {
                    $clusters['pendampingan'][] = [
                        'teacher_id' => $tid,
                        'name' => $teacher->user?->name ?? '-',
                        'nilai' => $nilaiAkhir,
                        'predikat' => $predikat,
                    ];
                } else {
                    $clusters['pembinaan_khusus'][] = [
                        'teacher_id' => $tid,
                        'name' => $teacher->user?->name ?? '-',
                        'nilai' => $nilaiAkhir,
                        'predikat' => $predikat,
                    ];
                }
            } else {
                $clusters['belum_dinilai'][] = [
                    'teacher_id' => $tid,
                    'name' => $teacher->user?->name ?? '-',
                    'nilai' => null,
                    'predikat' => 'Belum Dinilai',
                ];
            }

            $classSubject = '-';
            if ($latestJadwal) {
                $cls = $latestJadwal->schoolClass?->name ?? '-';
                $sub = $latestJadwal->subject?->name ?? '-';
                $classSubject = "{$cls} / {$sub}";
            }

            $teacherMatrix[] = [
                'teacher_id' => $tid,
                'name' => $teacher->user?->name ?? '-',
                'nip' => $teacher->nip ?: '-',
                'class_subject' => $classSubject,
                'supervisor_name' => $latestJadwal?->supervisor_display_name ?? '-',
                'perencanaan' => $avgPerencanaan,
                'pelaksanaan' => $avgPelaksanaan,
                'penilaian' => $avgPenilaian,
                'nilai_akhir' => $nilaiAkhir,
                'predikat' => $predikat,
                'coaching_done' => isset($coachingDoneTeacherIds[$tid]),
                'signature_complete' => isset($signatureCompleteTeacherIds[$tid]),
                'forms_count' => count($pickedMap),
            ];
        }

        // Blok 1: KPI Eksekutif Madrasah
        $totalTeachers = $teachers->count();
        $supervisedCount = count($scoredTeacherValues);
        $completionRate = $totalTeachers > 0 ? round(($supervisedCount / $totalTeachers) * 100, 1) : 0.0;
        $avgScore = $supervisedCount > 0 ? round(array_sum($scoredTeacherValues) / $supervisedCount, 2) : 0.0;
        $avgPredikat = $supervisedCount > 0 ? $this->scoringService->predikat($avgScore) : 'Belum Dinilai';

        arsort($teknikCounts);
        $dominantTeknikKey = array_key_first($teknikCounts);
        $dominantTeknikLabel = $dominantTeknikKey
            ? (SupervisiJadwal::TEKNIK_OPTIONS[$dominantTeknikKey] ?? ucfirst(str_replace('_', ' ', $dominantTeknikKey)))
            : '-';

        $dateRangeLabel = ($minDate && $maxDate)
            ? $minDate->translatedFormat('d M Y').' s.d. '.$maxDate->translatedFormat('d M Y')
            : 'Belum ada jadwal terlaksana';

        $distribution = [];
        foreach ($distributionCounts as $label => $count) {
            $distribution[$label] = [
                'label' => $label,
                'count' => $count,
                'percent' => $totalTeachers > 0 ? round(($count / $totalTeachers) * 100, 1) : 0.0,
            ];
        }

        $goodOrBetterCount = $distributionCounts['Baik Sekali'] + $distributionCounts['Baik'];
        $goodOrBetterRate = $supervisedCount > 0 ? round(($goodOrBetterCount / $supervisedCount) * 100, 1) : 0.0;

        $periodLabel = $scope === 'tahun'
            ? "Tahun Pelajaran {$referenceYear->name} (Semester Ganjil & Genap)"
            : "Tahun Pelajaran {$referenceYear->name} — Semester ".ucfirst((string) $referenceYear->semester);

        $defaultConclusion = $this->buildDefaultConclusion(
            $supervisedCount,
            $totalTeachers,
            $avgScore,
            $avgPredikat,
            $aspectAnalysis['top_weakest'],
            count($clusters['pembinaan_khusus'])
        );

        return [
            'period_label' => $periodLabel,
            'scope' => $scope,
            'kategori' => $kategori,
            'kpi' => [
                'total_teachers' => $totalTeachers,
                'supervised_teachers' => $supervisedCount,
                'completion_rate' => $completionRate,
                'avg_score' => $avgScore,
                'avg_predikat' => $avgPredikat,
                'good_or_better_count' => $goodOrBetterCount,
                'good_or_better_rate' => $goodOrBetterRate,
                'coaching_done_count' => count($coachingDoneTeacherIds),
                'signature_complete_count' => count($signatureCompleteTeacherIds),
                'date_range_label' => $dateRangeLabel,
                'dominant_teknik' => $dominantTeknikLabel,
            ],
            'distribution' => $distribution,
            'aspect_analysis' => $aspectAnalysis,
            'teacher_matrix' => $teacherMatrix,
            'matrix_summary' => [
                'avg' => $avgScore,
                'max' => ! empty($scoredTeacherValues) ? max($scoredTeacherValues) : 0.0,
                'min' => ! empty($scoredTeacherValues) ? min($scoredTeacherValues) : 0.0,
            ],
            'clusters' => $clusters,
            'supervisors' => $supervisors,
            'default_conclusion' => $defaultConclusion,
        ];
    }

    /**
     * @param  array<int, int>  $pickedHasilIds
     * @return array{component_averages: array<int, array<string, mixed>>, top_strongest: array<int, array<string, mixed>>, top_weakest: array<int, array<string, mixed>>}
     */
    private function buildAspectAnalysis(array $pickedHasilIds): array
    {
        $componentLabels = [
            'perencanaan' => 'Perencanaan Pembelajaran',
            'pelaksanaan' => 'Pelaksanaan Pembelajaran',
            'penilaian' => 'Penilaian Pembelajaran',
            'pengembangan' => 'Pengembangan Diri Guru',
            'pmm' => 'Observasi Kelas (PMM)',
        ];

        $componentBuckets = [
            'perencanaan' => [],
            'pelaksanaan' => [],
            'penilaian' => [],
            'pengembangan' => [],
            'pmm' => [],
        ];

        if (empty($pickedHasilIds)) {
            $componentAverages = [];
            foreach ($componentLabels as $key => $label) {
                $componentAverages[] = [
                    'key' => $key,
                    'label' => $label,
                    'percent' => 0.0,
                    'aspects_count' => 0,
                ];
            }

            return [
                'component_averages' => $componentAverages,
                'top_strongest' => [],
                'top_weakest' => [],
            ];
        }

        $rows = SupervisiDetailHasil::query()
            ->join('supervisi_aspek_penilaian as a', 'a.id', '=', 'supervisi_detail_hasil.aspek_id')
            ->join('supervisi_jenis_penilaian as j', 'j.id', '=', 'a.jenis_penilaian_id')
            ->whereIn('supervisi_detail_hasil.hasil_id', $pickedHasilIds)
            ->selectRaw('
                a.id as aspek_id,
                a.nama_aspek,
                a.tipe_skala,
                j.kode as jenis_kode,
                j.nama as jenis_nama,
                j.kategori_supervisi,
                j.skor_maksimal as jenis_max_skor,
                COUNT(*) as total_respon,
                AVG(supervisi_detail_hasil.skor) as avg_skor
            ')
            ->groupBy('a.id', 'a.nama_aspek', 'a.tipe_skala', 'j.kode', 'j.nama', 'j.kategori_supervisi', 'j.skor_maksimal')
            ->get();

        $aspects = [];
        foreach ($rows as $row) {
            $maxSkor = $row->tipe_skala === SupervisiAspekPenilaian::SKALA_PMM
                ? 3
                : ($row->tipe_skala === SupervisiAspekPenilaian::SKALA_REGULER ? 4 : (((int) $row->jenis_max_skor) === 3 ? 3 : 4));

            $avgSkor = round((float) $row->avg_skor, 2);
            $percent = $maxSkor > 0 ? round(($avgSkor / $maxSkor) * 100, 1) : 0.0;
            $groupKey = $this->resolveKomponenGroupByMeta((string) $row->jenis_kode, (string) $row->kategori_supervisi);

            if (isset($componentBuckets[$groupKey])) {
                $componentBuckets[$groupKey][] = $percent;
            }

            $aspects[] = [
                'aspek_id' => (int) $row->aspek_id,
                'nama_aspek' => (string) $row->nama_aspek,
                'jenis_nama' => (string) $row->jenis_nama,
                'komponen' => $componentLabels[$groupKey] ?? 'Lainnya',
                'avg_skor' => $avgSkor,
                'max_skor' => $maxSkor,
                'percent' => $percent,
                'total_respon' => (int) $row->total_respon,
            ];
        }

        $componentAverages = [];
        foreach ($componentLabels as $key => $label) {
            $vals = $componentBuckets[$key];
            $componentAverages[] = [
                'key' => $key,
                'label' => $label,
                'percent' => ! empty($vals) ? round(array_sum($vals) / count($vals), 1) : 0.0,
                'aspects_count' => count($vals),
            ];
        }

        $sortedDesc = collect($aspects)->sortByDesc('percent')->values();
        $sortedAsc = collect($aspects)->sortBy('percent')->values();

        return [
            'component_averages' => $componentAverages,
            'top_strongest' => $sortedDesc->take(5)->all(),
            'top_weakest' => $sortedAsc->take(5)->all(),
        ];
    }

    private function resolveKomponenGroup(?SupervisiJenisPenilaian $jenis): string
    {
        if (! $jenis) {
            return 'lainnya';
        }

        return $this->resolveKomponenGroupByMeta((string) $jenis->kode, (string) $jenis->kategori_supervisi);
    }

    private function resolveKomponenGroupByMeta(string $kode, string $kategori): string
    {
        if ($kategori === SupervisiJenisPenilaian::KATEGORI_OBSERVASI_PMM) {
            return 'pmm';
        }

        return match (strtoupper($kode)) {
            'REG-ADM', 'KURMER-ATP', 'KURMER-MODUL', 'KMA-PERENCANAAN' => 'perencanaan',
            'REG-PROSES', 'KMA-PELAKSANAAN' => 'pelaksanaan',
            'REG-EVAL', 'KMA-PENILAIAN' => 'penilaian',
            'REG-PENGEMBANGAN' => 'pengembangan',
            default => 'lainnya',
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $topWeakest
     */
    public function buildDefaultConclusion(
        int $supervisedCount,
        int $totalTeachers,
        float $avgScore,
        string $avgPredikat,
        array $topWeakest,
        int $pembinaanCount
    ): string {
        if ($supervisedCount === 0) {
            return 'Pelaksanaan supervisi pembelajaran pada periode ini belum memiliki data penilaian yang terekam. Diperlukan penjadwalan dan input hasil observasi oleh Tim Supervisor.';
        }

        $weakestNames = collect($topWeakest)->take(3)->pluck('nama_aspek')->implode(', ');
        $weakestClause = $weakestNames !== ''
            ? " Aspek prioritas yang perlu ditingkatkan melalui KKG/pendampingan adalah: {$weakestNames}."
            : '';

        $pembinaanClause = $pembinaanCount > 0
            ? " Sebanyak {$pembinaanCount} guru direkomendasikan mengikuti pembinaan khusus dan supervisi ulang."
            : ' Seluruh guru yang telah disupervisi mencapai kategori minimal Baik.';

        return "Dari {$totalTeachers} guru sasaran, sebanyak {$supervisedCount} guru telah disupervisi dengan rata-rata capaian madrasah {$avgScore} (Predikat {$avgPredikat}).{$weakestClause}{$pembinaanClause}";
    }
}
