<?php

namespace App\Services\Supervisi;

use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\Supervisi\SupervisiJadwal;
use App\Models\Teacher;
use Illuminate\Support\Collection;

class SupervisiRekomendasiService
{
    /**
     * Agregasi catatan observasi, rekomendasi komponen, dan rencana tindak lanjut per jadwal guru.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listRecommendations(
        ?AcademicYear $year = null,
        ?Teacher $supervisorFilter = null,
        ?string $ketercapaian = null,
        ?string $search = null
    ): Collection {
        $query = SupervisiJadwal::with([
            'teacher.user',
            'supervisorTeacher.user',
            'schoolClass',
            'subject',
            'hasils.jenisPenilaian',
            'hasils.detailHasils.aspek',
            'tindakLanjut',
            'signatures',
        ])
            ->when($year, fn ($q) => $q->where('academic_year_id', $year->id))
            ->when($supervisorFilter, fn ($q) => $q->where('supervisor_teacher_id', $supervisorFilter->id))
            ->when($ketercapaian, fn ($q) => $q->where('ketercapaian', $ketercapaian))
            ->where(function ($q): void {
                $q->whereHas('hasils')
                    ->orWhereHas('tindakLanjut');
            })
            ->orderBy('tanggal')
            ->orderBy('id');

        $jadwals = $query->get();

        if ($search !== null && trim($search) !== '') {
            $needle = mb_strtolower(trim($search));
            $jadwals = $jadwals->filter(function (SupervisiJadwal $j) use ($needle): bool {
                $teacherName = mb_strtolower((string) ($j->teacher?->user?->name ?? ''));
                $subjectName = mb_strtolower((string) ($j->subject?->name ?? ''));
                $className = mb_strtolower((string) ($j->schoolClass?->name ?? ''));

                return str_contains($teacherName, $needle)
                    || str_contains($subjectName, $needle)
                    || str_contains($className, $needle);
            })->values();
        }

        return $jadwals->map(function (SupervisiJadwal $jadwal): array {
            $catatanList = [];
            $rekomendasiList = [];

            foreach ($jadwal->hasils as $hasil) {
                $jenisNama = $hasil->jenisPenilaian?->nama ?? 'Komponen';
                if (! empty($hasil->rekomendasi)) {
                    $rekomendasiList[] = "[{$jenisNama}] {$hasil->rekomendasi}";
                }

                // Ambil catatan perbaikan prioritas (skor rendah lebih dulu) agar ringkas dan relevan
                $sortedDetails = $hasil->detailHasils->sortBy('skor');
                foreach ($sortedDetails as $detail) {
                    if (! empty($detail->catatan)) {
                        $catatanList[] = $detail->catatan;
                    }
                    if (! empty($detail->rekomendasi)) {
                        $rekomendasiList[] = $detail->rekomendasi;
                    }
                }
            }

            $tindakLanjut = $jadwal->tindakLanjut;
            if (! empty($tindakLanjut?->catatan_supervisor_c)) {
                $catatanList[] = $tindakLanjut->catatan_supervisor_c;
            }
            if (! empty($tindakLanjut?->tindak_lanjut_coaching)) {
                $rekomendasiList[] = $tindakLanjut->tindak_lanjut_coaching;
            }
            if (! empty($tindakLanjut?->rekomendasi_d)) {
                $rekomendasiList[] = $tindakLanjut->rekomendasi_d;
            }

            $rtlParts = array_filter([
                $tindakLanjut?->rencana_tindak_lanjut,
                $tindakLanjut?->coaching_action_plan,
                $tindakLanjut?->kesimpulan_d,
            ]);

            return [
                'jadwal' => $jadwal,
                'nilai_akhir' => $jadwal->nilai_akhir,
                'ketercapaian' => $jadwal->ketercapaian ?? '-',
                'catatan_items' => array_values(array_unique(array_slice($catatanList, 0, 5))),
                'rekomendasi_items' => array_values(array_unique(array_slice($rekomendasiList, 0, 5))),
                'rtl_items' => array_values(array_unique($rtlParts)),
                'has_signature' => $jadwal->signatures->isNotEmpty(),
            ];
        })->values();
    }

    /**
     * Siapkan payload cetak dokumen Catatan & Rekomendasi Hasil Supervisi.
     *
     * @return array<string, mixed>
     */
    public function buildPrintPayload(
        ?AcademicYear $year = null,
        ?Teacher $supervisorFilter = null,
        ?string $ketercapaian = null,
        ?string $search = null
    ): array {
        $setting = AttendanceSetting::with('headmasterTeacher.user')->first();
        $rows = $this->listRecommendations($year, $supervisorFilter, $ketercapaian, $search);

        return [
            'year' => $year,
            'setting' => $setting,
            'rows' => $rows,
            'supervisorFilter' => $supervisorFilter,
            'ketercapaian' => $ketercapaian,
        ];
    }
}
