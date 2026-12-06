<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AttendanceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'mode',
        'tolerance_minutes',
        'school_name',
        'npsn',
        'level',
        'school_address',
        'school_province',
        'school_city',
        'school_district',
        'school_village',
        'logo',
        'favicon',
        'kop_government_name',
        'kop_institution_name',
        'kop_school_name',
        'kop_address',
        'kop_postal_code',
        'kop_phone',
        'kop_email',
        'kop_website',
        'kop_logo_left',
        'kop_logo_right',
        'kop_border_style',
        'kop_is_active',
        'card_school_name',
        'card_title',
        'card_logo',
        'card_validity_text',
        'card_back_instructions',
        'card_width_cm',
        'card_height_cm',
        'card_theme_color',
        'card_template',
        'card_orientation',
        'card_show_back_token',
        'card_show_signature',
        'card_principal_name',
        'card_principal_nip',
        'headmaster_teacher_id',
        'can_homeroom_edit_schedule',
        'homeroom_schedule_deadline',
    ];

    public function headmasterTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'headmaster_teacher_id');
    }

    public function getHeadmasterNameAttribute(): ?string
    {
        return $this->card_principal_name;
    }

    public function getHeadmasterNipAttribute(): ?string
    {
        return $this->card_principal_nip;
    }

    public function getProvinceAttribute(): ?string
    {
        return $this->school_province;
    }

    public function getCityAttribute(): ?string
    {
        return $this->school_city;
    }

    public function getDistrictAttribute(): ?string
    {
        return $this->school_district;
    }

    public function getVillageAttribute(): ?string
    {
        return $this->school_village;
    }

    protected function casts(): array
    {
        return [
            'tolerance_minutes' => 'integer',
            'kop_is_active' => 'boolean',
            'card_show_back_token' => 'boolean',
            'card_show_signature' => 'boolean',
            'can_homeroom_edit_schedule' => 'boolean',
            'homeroom_schedule_deadline' => 'date',
            'card_width_cm' => 'decimal:2',
            'card_height_cm' => 'decimal:2',
        ];
    }

    /**
     * Memeriksa apakah akses pengisian jadwal bagi Wali Kelas sedang aktif.
     * Aktif jika toggle ON dan batas waktu (deadline) belum terlewati.
     */
    public function isHomeroomScheduleEditOpen(): bool
    {
        if (! $this->can_homeroom_edit_schedule) {
            return false;
        }

        if ($this->homeroom_schedule_deadline) {
            $now = Carbon::now('Asia/Jakarta');
            $deadline = Carbon::parse($this->homeroom_schedule_deadline)->endOfDay();
            if ($now->gt($deadline)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Cek apakah batas waktu pengisian sudah kedaluwarsa.
     */
    public function isHomeroomScheduleDeadlineExpired(): bool
    {
        if (! $this->homeroom_schedule_deadline) {
            return false;
        }

        return Carbon::now('Asia/Jakarta')->gt(
            Carbon::parse($this->homeroom_schedule_deadline)->endOfDay()
        );
    }

    public function getCardLogoUrlAttribute(): ?string
    {
        if ($this->card_logo && Storage::disk('public')->exists($this->card_logo)) {
            return asset('storage/'.$this->card_logo);
        }

        if ($this->logo && Storage::disk('public')->exists($this->logo)) {
            return asset('storage/'.$this->logo);
        }

        return null;
    }

    public function getCardSignatureUrlAttribute(): ?string
    {
        if ($this->card_signature_image && Storage::disk('public')->exists($this->card_signature_image)) {
            return asset('storage/'.$this->card_signature_image);
        }

        return null;
    }

    public function getResolvedCardSchoolNameAttribute(): string
    {
        return ! empty($this->card_school_name)
            ? $this->card_school_name
            : ($this->school_name ?? 'MIN 2 TANGGAMUS');
    }

    public function getResolvedCardTitleAttribute(): string
    {
        return ! empty($this->card_title)
            ? $this->card_title
            : 'KARTU SISWA';
    }

    public function getResolvedCardValidityTextAttribute(): string
    {
        return ! empty($this->card_validity_text)
            ? $this->card_validity_text
            : 'BERLAKU SELAMA MENJADI SISWA';
    }

    public function getResolvedCardBackInstructionsAttribute(): string
    {
        return ! empty($this->card_back_instructions)
            ? $this->card_back_instructions
            : 'Arahkan layar ponsel ini ke kamera scanner sekolah. Pastikan kecerahan layar maksimal.';
    }

    public function getResolvedCardTemplateAttribute(): string
    {
        $allowed = ['modern_landscape', 'lanyard_portrait', 'minimalist'];

        return in_array($this->card_template, $allowed, true)
            ? $this->card_template
            : 'modern_landscape';
    }

    public function getResolvedCardOrientationAttribute(): string
    {
        if ($this->resolved_card_template === 'lanyard_portrait') {
            return 'portrait';
        }

        return in_array($this->card_orientation, ['landscape', 'portrait'], true)
            ? $this->card_orientation
            : 'landscape';
    }
}
