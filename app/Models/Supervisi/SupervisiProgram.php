<?php

namespace App\Models\Supervisi;

use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupervisiProgram extends Model
{
    protected $table = 'supervisi_programs';

    protected $fillable = [
        'academic_year_id',
        'nomor_dokumen',
        'judul',
        'dasar_hukum',
        'latar_belakang',
        'tujuan',
        'ruang_lingkup',
        'sasaran',
        'pendekatan_metode',
        'prinsip_supervisi',
        'indikator_keberhasilan',
        'jadwal_rencana',
        'penutup',
        'pengawas_nama',
        'pengawas_nip',
        'komite_nama',
        'tanggal_penetapan',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'jadwal_rencana' => 'array',
            'tanggal_penetapan' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
