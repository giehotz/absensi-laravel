<?php

namespace App\Models\Supervisi;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupervisiJenisPenilaian extends Model
{
    public const KATEGORI_REGULER = 'reguler';

    public const KATEGORI_OBSERVASI_PMM = 'observasi_kelas_pmm';

    public const KATEGORI_PERANGKAT_AJAR = 'perangkat_ajar';

    public const KATEGORI_KMA_6334 = 'kma_6334';

    protected $table = 'supervisi_jenis_penilaian';

    protected $fillable = [
        'nama',
        'kode',
        'kategori_supervisi',
        'dimensi_pmm',
        'skor_maksimal',
        'kategori_skor',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'skor_maksimal' => 'integer',
            'kategori_skor' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function aspekPenilaians(): HasMany
    {
        return $this->hasMany(SupervisiAspekPenilaian::class, 'jenis_penilaian_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function hasilSupervisis(): HasMany
    {
        return $this->hasMany(SupervisiHasil::class, 'jenis_penilaian_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByKategori(Builder $query, string $kategori): Builder
    {
        return $query->where('kategori_supervisi', $kategori);
    }

    public function scopeOrderedCanonical(Builder $query): Builder
    {
        return $query->orderByRaw("CASE
            WHEN kode = 'REG-ADM' THEN 1
            WHEN kategori_supervisi = 'perangkat_ajar' THEN 2
            WHEN kategori_supervisi = 'reguler' THEN 3
            WHEN kategori_supervisi = 'observasi_kelas_pmm' THEN 4
            WHEN kategori_supervisi = 'kma_6334' THEN 5
            ELSE 6
        END")->orderBy('id');
    }

    public function canonicalRank(): int
    {
        if ($this->kode === 'REG-ADM') {
            return 1;
        }

        return match ($this->kategori_supervisi) {
            self::KATEGORI_PERANGKAT_AJAR => 2,
            self::KATEGORI_REGULER => 3,
            self::KATEGORI_OBSERVASI_PMM => 4,
            self::KATEGORI_KMA_6334 => 5,
            default => 6,
        };
    }

    public function groupKey(): string
    {
        if ($this->kode === 'REG-ADM' || $this->kategori_supervisi === self::KATEGORI_PERANGKAT_AJAR) {
            return 'A';
        }

        return match ($this->kategori_supervisi) {
            self::KATEGORI_REGULER => 'B',
            self::KATEGORI_OBSERVASI_PMM => 'C',
            self::KATEGORI_KMA_6334 => 'D',
            default => 'B',
        };
    }

    public function groupLabel(?string $key = null): string
    {
        return self::labelForGroup($key ?? $this->groupKey());
    }

    public static function labelForGroup(string $key): string
    {
        return match ($key) {
            'A' => 'A. Administrasi & Telaah Perangkat Ajar',
            'B' => 'B. Proses, Evaluasi & Pengembangan Diri',
            'C' => 'C. Observasi Praktik Kinerja PMM',
            'D' => 'D. Instrumen Juknis SK 6334/2021 (MI)',
            default => 'Komponen Penilaian Lainnya',
        };
    }

    public function isPmm(): bool
    {
        return $this->kategori_supervisi === self::KATEGORI_OBSERVASI_PMM;
    }
}
