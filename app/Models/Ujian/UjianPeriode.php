<?php

namespace App\Models\Ujian;

use App\Models\AcademicYear;
use App\Services\Ujian\TingkatParser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class UjianPeriode extends Model
{
    use HasFactory;

    protected $table = 'ujian_periode';

    protected $fillable = [
        'ujian_jenis_id',
        'academic_year_id',
        'nama_periode',
        'tahun_pelajaran',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'tempat_cetak',
        'tanggal_cetak_kartu',
        'is_active',
        'izinkan_pengisian_awal',
        'metode_ujian_rules',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'izinkan_pengisian_awal' => 'boolean',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_cetak_kartu' => 'date',
            'metode_ujian_rules' => 'array',
        ];
    }

    public function resolveMetodeFor(int|string|null $level, ?int $classId = null): string
    {
        $rules = $this->metode_ujian_rules ?? [];

        if ($classId !== null && isset($rules['by_class'][(string) $classId])) {
            $val = $rules['by_class'][(string) $classId];

            return in_array($val, ['tertulis', 'cbt'], true) ? $val : 'tertulis';
        }

        if ($level !== null && $level !== '' && isset($rules['by_level'][(string) $level])) {
            $val = $rules['by_level'][(string) $level];

            return in_array($val, ['tertulis', 'cbt'], true) ? $val : 'tertulis';
        }

        // Default aturan MI: Tingkat 4-6 menggunakan CBT, Tingkat 1-3 menggunakan Tertulis
        $parsedLevel = TingkatParser::parseSingle((string) $level);
        if ($parsedLevel !== null && in_array($parsedLevel, ['4', '5', '6'], true)) {
            return 'cbt';
        }

        return 'tertulis';
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(UjianJenis::class, 'ujian_jenis_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function panitias(): HasMany
    {
        return $this->hasMany(UjianPanitia::class, 'ujian_periode_id');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(UjianJadwal::class, 'ujian_periode_id');
    }

    public function pesertas(): HasMany
    {
        return $this->hasMany(UjianPeserta::class, 'ujian_periode_id');
    }

    public function pengaturanTtd(): HasOne
    {
        return $this->hasOne(UjianPengaturanTtd::class, 'ujian_periode_id');
    }

    public function kelompokConfigs(): HasMany
    {
        return $this->hasMany(UjianPeriodeKelompok::class, 'ujian_periode_id');
    }

    public function getKelompokConfig(string $kelompok): ?UjianPeriodeKelompok
    {
        if ($this->relationLoaded('kelompokConfigs')) {
            return $this->kelompokConfigs->firstWhere('kelompok', $kelompok);
        }

        return $this->kelompokConfigs()->where('kelompok', $kelompok)->first();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
