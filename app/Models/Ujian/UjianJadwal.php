<?php

namespace App\Models\Ujian;

use App\Models\Cbt\CbtSchedule;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\Ujian\ClassLabelResolver;
use App\Services\Ujian\TingkatParser;
use App\Services\Ujian\UjianJadwalSyncService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

class UjianJadwal extends Model
{
    use HasFactory;

    protected $table = 'ujian_jadwal';

    protected $fillable = [
        'ujian_periode_id',
        'subject_id',
        'nama_mapel_kustom',
        'school_class_id',
        'tingkat',
        'tanggal_ujian',
        'jam_mulai',
        'jam_selesai',
        'sesi_ke',
        'durasi_menit',
        'jenis_soal',
        'metode_ujian',
        'catatan',
    ];

    protected static function booted(): void
    {
        static::saving(function (UjianJadwal $jadwal): void {
            if ($jadwal->school_class_id) {
                $schoolClass = $jadwal->schoolClass ?? SchoolClass::query()->find($jadwal->school_class_id);
                if ($schoolClass) {
                    $resolved = ClassLabelResolver::levelFromName($schoolClass->name)
                        ?? TingkatParser::parseSingle((string) $schoolClass->level);
                    if ($resolved !== null) {
                        $jadwal->tingkat = $resolved;
                    }
                }
            } elseif ($jadwal->tingkat !== null && trim((string) $jadwal->tingkat) !== '') {
                $parsed = TingkatParser::parse((string) $jadwal->tingkat);
                if (count($parsed) > 1) {
                    throw new InvalidArgumentException("Kolom tingkat pada ujian_jadwal harus atomik (1 tingkat per baris), diterima: '{$jadwal->tingkat}'.");
                }
                if (count($parsed) === 1) {
                    $jadwal->tingkat = $parsed[0];
                }
            }
        });

        static::creating(function (UjianJadwal $jadwal): void {
            if (empty($jadwal->metode_ujian)) {
                $jadwal->metode_ujian = app(UjianJadwalSyncService::class)->resolveMetodeForJadwal($jadwal);
            }
        });

        static::created(function (UjianJadwal $jadwal): void {
            if ($jadwal->metode_ujian === 'cbt') {
                app(UjianJadwalSyncService::class)->syncFromUjianJadwal($jadwal);
            }
        });

        static::updated(function (UjianJadwal $jadwal): void {
            if ($jadwal->wasChanged(['ujian_periode_id', 'tanggal_ujian', 'jam_mulai', 'jam_selesai', 'durasi_menit', 'sesi_ke', 'metode_ujian'])) {
                app(UjianJadwalSyncService::class)->syncFromUjianJadwal($jadwal);
            }
        });

        static::deleting(function (UjianJadwal $jadwal): bool {
            $linked = $jadwal->cbtSchedule()->first();
            if (! $linked) {
                return true;
            }

            if ($linked->studentDurations()->exists()) {
                return false;
            }

            $linked->delete();

            return true;
        });
    }

    protected function casts(): array
    {
        return [
            'tanggal_ujian' => 'date',
            'sesi_ke' => 'integer',
            'durasi_menit' => 'integer',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(UjianPeriode::class, 'ujian_periode_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function pengawas(): HasMany
    {
        return $this->hasMany(UjianJadwalPengawas::class, 'ujian_jadwal_id');
    }

    public function cbtSchedule(): HasOne
    {
        return $this->hasOne(CbtSchedule::class, 'ujian_jadwal_id');
    }

    public function getNamaMapelAttribute(): string
    {
        return $this->subject?->name ?? $this->nama_mapel_kustom ?? '-';
    }

    public function getTargetKelasAttribute(): string
    {
        if ($this->schoolClass) {
            return $this->schoolClass->name;
        }

        if ($this->tingkat) {
            return 'Tingkat '.$this->tingkat;
        }

        return 'Semua Kelas';
    }

    /**
     * Mendapatkan daftar angka tingkat kelas target (e.g. ['1'], ['1', '2'], dll).
     *
     * @return array<int, string>
     */
    public function getTargetLevels(): array
    {
        if ($this->tingkat && $this->tingkat !== 'Semua Tingkat') {
            return array_values(array_filter(array_map('trim', explode(',', $this->tingkat))));
        }

        if ($this->schoolClass) {
            preg_match('/\d+/', $this->schoolClass->name, $matches);
            if (! empty($matches)) {
                return [$matches[0]];
            }
        }

        return ['1', '2', '3', '4', '5', '6'];
    }
}
