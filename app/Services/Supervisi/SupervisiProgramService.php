<?php

namespace App\Services\Supervisi;

use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\Supervisi\SupervisiJadwal;
use App\Models\Supervisi\SupervisiJenisPenilaian;
use App\Models\Supervisi\SupervisiProgram;
use App\Models\Supervisi\SupervisiSupervisor;
use App\Models\Teacher;

class SupervisiProgramService
{
    /**
     * Hasilkan draf template Program Pengawasan Pembelajaran standar KMA 624/2021 & SK Dirjen Pendis 6334/2021.
     *
     * @return array<string, mixed>
     */
    public function defaultTemplate(?AcademicYear $year = null): array
    {
        $semesterLabel = $year ? ucfirst($year->semester) : 'Ganjil';
        $tahunLabel = $year?->name ?? now()->format('Y').'/'.(now()->year + 1);
        $guruCount = Teacher::query()->excludeKepala()->count();
        $setting = AttendanceSetting::with('headmasterTeacher.user')->first();
        $schoolName = $setting?->kop_school_name ?: ($setting?->school_name ?: 'Madrasah');

        return [
            'nomor_dokumen' => 'PROG-SUP/'.($year ? str_replace('/', '-', $year->name) : now()->format('Y')).'/001',
            'judul' => "Program Pengawasan dan Supervisi Pembelajaran Semester {$semesterLabel} Tahun Pelajaran {$tahunLabel}",
            'dasar_hukum' => implode("\n", [
                '1. Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional.',
                '2. Peraturan Pemerintah Nomor 57 Tahun 2021 tentang Standar Nasional Pendidikan sebagaimana telah diubah dengan PP Nomor 4 Tahun 2022.',
                '3. Peraturan Menteri Agama (PMA) Nomor 90 Tahun 2013 tentang Penyelenggaraan Pendidikan Madrasah sebagaimana telah diubah dengan PMA Nomor 66 Tahun 2016.',
                '4. Keputusan Menteri Agama (KMA) Nomor 624 Tahun 2021 tentang Pedoman Supervisi Pembelajaran pada Madrasah.',
                '5. Keputusan Direktur Jenderal Pendidikan Islam Nomor 6334 Tahun 2021 tentang Petunjuk Teknis Supervisi Pembelajaran pada Madrasah Ibtidaiyah.',
            ]),
            'latar_belakang' => "Supervisi pembelajaran merupakan bagian penting dalam penjaminan mutu pendidikan di {$schoolName}. Pelaksanaan supervisi akademik secara terencana, objektif, konstruktif, dan berkelanjutan diharapkan mampu meningkatkan kompetensi pedagogik dan profesional pendidik dalam merencanakan, melaksanakan, serta mengevaluasi proses pembelajaran yang berpusat pada peserta didik.",
            'tujuan' => implode("\n", [
                '1. Membantu guru meningkatkan kualitas perencanaan pembelajaran (ATP, Modul Ajar/RPP, dan perangkat ajar).',
                '2. Mengamati dan membina pelaksanaan proses pembelajaran aktif, kreatif, efektif, dan menyenangkan di kelas.',
                '3. Memberikan umpan balik konstruktif melalui pendampingan pra-observasi, observasi kelas, dan pasca-observasi / Coaching TIRTA.',
                '4. Memetakan kebutuhan pengembangan keprofesian berkelanjutan (PKB) guru di madrasah.',
            ]),
            'ruang_lingkup' => implode("\n", [
                '1. Supervisi Administrasi dan Perencanaan Pembelajaran (Telaah Perangkat Ajar).',
                '2. Supervisi Pelaksanaan Pembelajaran di Kelas (Observasi Kunjungan Kelas & Instrumen PMM).',
                '3. Supervisi Penilaian Hasil Belajar Peserta Didik.',
                '4. Pembinaan dan Tindak Lanjut (Coaching TIRTA, KKG/MGMP internal, dan Tutor Sebaya).',
            ]),
            'sasaran' => "Seluruh pendidik aktif pada {$schoolName} ({$guruCount} guru kelas dan guru mata pelajaran) pada Semester {$semesterLabel} Tahun Pelajaran {$tahunLabel}.",
            'pendekatan_metode' => implode("\n", [
                '1. Pendekatan: Direktif (pembinaan langsung), Non-Direktif (reflektif mandiri), dan Kolaboratif (kemitrakerjaan).',
                '2. Teknik Individual: Kunjungan kelas, observasi kelas, pertemuan pra-observasi, pertemuan pasca-observasi, dan Coaching TIRTA.',
                '3. Teknik Kelompok: Pertemuan awal dewan guru, rapat evaluasi supervisi, diskusi KKG/MGMP madrasah, dan workshop internal.',
            ]),
            'prinsip_supervisi' => 'Praktis, sistematis, objektif, realistis, antisipatif, konstruktif, kooperatif, kekeluargaan, demokratis, aktif, humanis, berkesinambungan, terpadu, dan konfidensial (KMA 624/2021).',
            'indikator_keberhasilan' => implode("\n", [
                '1. Minimal 95% guru memiliki perangkat pembelajaran lengkap dan terverifikasi sebelum observasi.',
                '2. Minimal 90% guru mencapai kategori ketercapaian minimal Baik (nilai akhir >= 76) pada instrumen supervisi.',
                '3. 100% guru yang memperoleh catatan perbaikan mendapatkan sesi tindak lanjut dan coaching.',
            ]),
            'jadwal_rencana' => [
                ['tahap' => 'Pertemuan Awal & Sosialisasi Program', 'waktu' => 'Minggu ke-1–2 Awal Semester', 'penanggung_jawab' => 'Kepala Madrasah & Tim Supervisor'],
                ['tahap' => 'Telaah Perangkat Ajar & Pra-Observasi', 'waktu' => 'Minggu ke-3–4', 'penanggung_jawab' => 'Supervisor & Guru'],
                ['tahap' => 'Pelaksanaan Observasi Pembelajaran di Kelas', 'waktu' => 'Bulan ke-2 s.d. ke-4 Semester', 'penanggung_jawab' => 'Tim Supervisor'],
                ['tahap' => 'Pasca-Observasi, Coaching TIRTA & Tindak Lanjut', 'waktu' => 'Maksimal 7 Hari Pasca-Observasi', 'penanggung_jawab' => 'Supervisor & Guru'],
                ['tahap' => 'Rapat Evaluasi, Pelaporan & Pengesahan Akhir', 'waktu' => 'Akhir Semester', 'penanggung_jawab' => 'Kepala Madrasah & Admin Supervisi'],
            ],
            'penutup' => 'Program Pengawasan dan Supervisi Pembelajaran ini menjadi acuan operasional seluruh unsur pimpinan, tim supervisor, dan pendidik. Keberhasilan pelaksanaannya bergantung pada komitmen bersama dalam membangun budaya mutu pembelajaran yang berkelanjutan.',
            'tanggal_penetapan' => now()->toDateString(),
        ];
    }

    /**
     * Siapkan payload lengkap untuk halaman cetak A4 Program Pengawasan Pembelajaran.
     *
     * @return array<string, mixed>
     */
    public function buildPrintPayload(SupervisiProgram $program): array
    {
        $program->loadMissing(['academicYear', 'creator']);
        SupervisiSupervisor::ensureHeadmastersSynced();

        $setting = AttendanceSetting::with('headmasterTeacher.user')->first();
        $supervisors = SupervisiSupervisor::with('teacher.user')->active()->get();
        $jenisList = SupervisiJenisPenilaian::query()->active()->orderBy('id')->get();
        $jadwals = SupervisiJadwal::with(['teacher.user', 'supervisorTeacher.user', 'schoolClass', 'subject'])
            ->where('academic_year_id', $program->academic_year_id)
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        return [
            'program' => $program,
            'setting' => $setting,
            'supervisors' => $supervisors,
            'jenisList' => $jenisList,
            'jadwals' => $jadwals,
        ];
    }
}
