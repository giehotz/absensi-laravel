<?php

namespace App\Models\Supervisi;

use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupervisiPertemuan extends Model
{
    public const JENIS_PERTEMUAN_AWAL = 'pertemuan_awal';

    public const JENIS_PRA_OBSERVASI = 'pra_observasi';

    public const JENIS_PASCA_OBSERVASI = 'pasca_observasi';

    public const JENIS_COACHING = 'coaching';

    public const JENIS_RAPAT_EVALUASI = 'rapat_evaluasi';

    public const JENIS_OPTIONS = [
        self::JENIS_PERTEMUAN_AWAL => 'Pertemuan Awal / Sosialisasi',
        self::JENIS_PRA_OBSERVASI => 'Pertemuan Pra-Observasi',
        self::JENIS_PASCA_OBSERVASI => 'Pertemuan Pasca-Observasi',
        self::JENIS_COACHING => 'Pertemuan Coaching TIRTA',
        self::JENIS_RAPAT_EVALUASI => 'Rapat Evaluasi & Tindak Lanjut',
    ];

    protected $table = 'supervisi_pertemuans';

    protected $fillable = [
        'academic_year_id',
        'jadwal_id',
        'jenis_pertemuan',
        'nomor_surat',
        'perihal',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'tempat',
        'pimpinan_rapat',
        'notulis',
        'perwakilan_guru',
        'agenda',
        'susunan_acara',
        'notulen',
        'kesepakatan',
        'daftar_hadir',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'daftar_hadir' => 'array',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(SupervisiJadwal::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function jenisLabel(): string
    {
        return self::JENIS_OPTIONS[$this->jenis_pertemuan] ?? ucfirst(str_replace('_', ' ', $this->jenis_pertemuan));
    }
}
