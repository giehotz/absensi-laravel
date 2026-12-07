<?php

namespace App\Services\Supervisi;

use App\Models\AcademicYear;
use App\Models\AttendanceSetting;
use App\Models\Supervisi\SupervisiJadwal;
use App\Models\Supervisi\SupervisiPertemuan;
use App\Models\Teacher;

class SupervisiPertemuanService
{
    /**
     * Draf awal Dokumen Pertemuan Supervisi (Undangan, Daftar Hadir, Notulen, Berita Acara).
     *
     * @return array<string, mixed>
     */
    public function defaultDraft(?AcademicYear $year = null, ?SupervisiJadwal $jadwal = null, string $jenis = SupervisiPertemuan::JENIS_PERTEMUAN_AWAL): array
    {
        $setting = AttendanceSetting::with('headmasterTeacher.user')->first();
        $kepalaNama = $setting?->headmasterTeacher?->user?->name ?? $setting?->headmaster_name ?? 'Kepala Madrasah';
        $tahunLabel = $year?->name ?? now()->format('Y').'/'.(now()->year + 1);
        $semesterLabel = $year ? ucfirst($year->semester) : 'Ganjil';

        $peserta = [];
        if ($jadwal) {
            $jadwal->loadMissing(['teacher.user', 'supervisorTeacher.user', 'subject', 'schoolClass']);
            $guruNama = $jadwal->teacher?->user?->name ?? 'Guru';
            $supNama = $jadwal->supervisor_display_name;

            $peserta[] = [
                'nama' => $supNama,
                'nip' => $jadwal->supervisorTeacher?->nip ?? '-',
                'jabatan' => 'Supervisor / Penilai',
                'hadir' => true,
            ];
            $peserta[] = [
                'nama' => $guruNama,
                'nip' => $jadwal->teacher?->nip ?? '-',
                'jabatan' => 'Guru ('.($jadwal->schoolClass?->name ?? '-').' / '.($jadwal->subject?->name ?? '-').')',
                'hadir' => true,
            ];

            $perihal = match ($jenis) {
                SupervisiPertemuan::JENIS_PRA_OBSERVASI => "Pertemuan Pra-Observasi Supervisi - {$guruNama}",
                SupervisiPertemuan::JENIS_PASCA_OBSERVASI => "Pertemuan Pasca-Observasi & Umpan Balik - {$guruNama}",
                SupervisiPertemuan::JENIS_COACHING => "Sesi Coaching TIRTA Supervisi - {$guruNama}",
                default => "Pertemuan Supervisi Pembelajaran - {$guruNama}",
            };

            $agenda = 'Pembahasan persiapan/hasil supervisi pembelajaran mata pelajaran '.($jadwal->subject?->name ?? '-').' kelas '.($jadwal->schoolClass?->name ?? '-')." bersama {$guruNama}.";
        } else {
            $teachers = Teacher::with('user')->excludeKepala()->get()->sortBy(fn (Teacher $t) => $t->user?->name ?? '');
            foreach ($teachers as $teacher) {
                $peserta[] = [
                    'nama' => $teacher->user?->name ?? 'Guru',
                    'nip' => $teacher->nip ?? '-',
                    'jabatan' => 'Dewan Guru',
                    'hadir' => true,
                ];
            }

            $perihal = "Pertemuan Awal & Koordinasi Supervisi Pembelajaran Semester {$semesterLabel} TP {$tahunLabel}";
            $agenda = 'Sosialisasi jadwal, instrumen, dan mekanisme pelaksanaan supervisi pembelajaran (Pra-Observasi, Observasi Kelas, dan Pasca-Observasi / Coaching TIRTA).';
        }

        return [
            'jenis_pertemuan' => $jenis,
            'nomor_surat' => 'UND-SUP/'.now()->format('m/Y').'/001',
            'perihal' => $perihal,
            'tanggal' => $jadwal?->tanggal?->format('Y-m-d') ?? now()->toDateString(),
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'tempat' => 'Ruang Guru / Ruang Rapat Madrasah',
            'pimpinan_rapat' => $kepalaNama,
            'notulis' => $jadwal?->supervisor_display_name ?? 'Tim Supervisi',
            'perwakilan_guru' => $jadwal?->teacher?->user?->name ?? ($peserta[0]['nama'] ?? 'Perwakilan Dewan Guru'),
            'agenda' => $agenda,
            'susunan_acara' => implode("\n", [
                '1. Pembukaan',
                '2. Pengarahan Pimpinan Rapat / Supervisor',
                '3. Pemaparan Agenda, Jadwal, dan Instrumen Supervisi',
                '4. Diskusi, Refleksi, dan Tanya Jawab',
                '5. Penetapan Kesepakatan & Penutup',
            ]),
            'notulen' => 'Pertemuan berjalan tertib dan kondusif. Pimpinan rapat menyampaikan tujuan dan tahapan supervisi pembelajaran secara humanis, objektif, dan konstruktif sesuai KMA 624/2021.',
            'kesepakatan' => implode("\n", [
                '1. Pelaksanaan supervisi dilaksanakan dalam 3 tahap: Pra-Observasi, Observasi KBM, dan Pasca-Observasi/Tindak Lanjut.',
                '2. Guru menyiapkan perangkat pembelajaran dan berpartisipasi aktif sesuai jadwal yang disepakati.',
            ]),
            'daftar_hadir' => $peserta,
        ];
    }

    /**
     * Siapkan payload cetak Dokumen Pertemuan Supervisi (Undangan, Daftar Hadir, Notulen, Berita Acara).
     *
     * @return array<string, mixed>
     */
    public function buildPrintPayload(SupervisiPertemuan $pertemuan, string $bagian = 'semua'): array
    {
        $pertemuan->loadMissing(['academicYear', 'jadwal.teacher.user', 'jadwal.supervisorTeacher.user', 'jadwal.schoolClass', 'jadwal.subject']);
        $setting = AttendanceSetting::with('headmasterTeacher.user')->first();

        $allowedParts = ['semua', 'undangan', 'daftar_hadir', 'notulen', 'berita_acara'];
        $selectedPart = in_array($bagian, $allowedParts, true) ? $bagian : 'semua';

        return [
            'pertemuan' => $pertemuan,
            'setting' => $setting,
            'bagian' => $selectedPart,
        ];
    }
}
