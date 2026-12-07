<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceArchive;
use App\Models\AttendanceSetting;
use App\Models\SchoolClass;
use App\Models\Supervisi\SupervisiSupervisor;
use App\Models\Teacher;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        protected ImageUploadService $imageUploadService
    ) {}

    public function index(): View
    {
        $setting = AttendanceSetting::first() ?? AttendanceSetting::create([
            'mode' => 'daily',
            'tolerance_minutes' => 15,
            'school_name' => 'MIN 2 Tanggamus',
            'npsn' => '60705691',
            'level' => 'MI',
            'school_address' => 'Jl. Lapangan Ampera No.109',
        ]);

        $academicYears = AcademicYear::withCount('schoolClasses')
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        $activeAttendanceCount = Attendance::count();
        $archivedAttendanceCount = AttendanceArchive::count();

        foreach ($academicYears as $ay) {
            $ay->year_classes_count = SchoolClass::forAcademicYearName($ay->name)->count();

            $ay->active_records_count = Attendance::whereDate('date', '>=', $ay->start_date)
                ->whereDate('date', '<=', $ay->end_date)
                ->count();

            $ay->archived_records_count = AttendanceArchive::where('academic_year_id', $ay->id)
                ->orWhere(function ($q) use ($ay) {
                    $q->whereNull('academic_year_id')
                        ->whereDate('date', '>=', $ay->start_date)
                        ->whereDate('date', '<=', $ay->end_date);
                })
                ->count();
        }

        $teachers = Teacher::with('user')
            ->get()
            ->sortBy(fn ($t) => [($t->isKepala() ? 0 : 1), $t->user?->name ?? ''])
            ->values();

        $backupFiles = collect();
        if (Auth::user()?->isAdmin()) {
            $backupDir = storage_path('app/private/backups');
            if (is_dir($backupDir)) {
                $backupFiles = collect(File::glob($backupDir.DIRECTORY_SEPARATOR.'backup_*.gz'))
                    ->filter(fn (string $p): bool => is_file($p))
                    ->map(function (string $path): array {
                        $mtime = filemtime($path) ?: time();
                        $bytes = filesize($path) ?: 0;

                        return [
                            'name' => basename($path),
                            'size_kb' => round($bytes / 1024, 1),
                            'created_at' => Carbon::createFromTimestamp($mtime),
                            'mtime' => $mtime,
                        ];
                    })
                    ->sortByDesc('mtime')
                    ->take(7)
                    ->values();
            }
        }

        return view('admin.settings.index', compact(
            'setting',
            'academicYears',
            'activeAttendanceCount',
            'archivedAttendanceCount',
            'teachers',
            'backupFiles'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:daily,per_lesson'],
            'tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'active_academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'school_name' => ['nullable', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'level' => ['nullable', 'in:SD,MI,SMP,MTs,SMA,MA,SMK'],
            'school_address' => ['nullable', 'string', 'max:500'],
            'school_province' => ['nullable', 'string', 'max:100'],
            'school_city' => ['nullable', 'string', 'max:100'],
            'school_district' => ['nullable', 'string', 'max:100'],
            'school_village' => ['nullable', 'string', 'max:100'],
            'headmaster_teacher_id' => ['nullable', 'exists:teachers,id'],
            'card_principal_name' => ['nullable', 'string', 'max:255'],
            'card_principal_nip' => ['nullable', 'string', 'max:50'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,jpg,jpeg,svg,webp', 'max:1024'],
            'remove_favicon' => ['nullable', 'boolean'],

            // Pengaturan Kop Surat
            'kop_government_name' => ['nullable', 'string', 'max:200'],
            'kop_institution_name' => ['nullable', 'string', 'max:200'],
            'kop_school_name' => ['nullable', 'string', 'max:200'],
            'kop_address' => ['nullable', 'string', 'max:500'],
            'kop_postal_code' => ['nullable', 'string', 'max:10'],
            'kop_phone' => ['nullable', 'string', 'max:50'],
            'kop_email' => ['nullable', 'string', 'max:100'],
            'kop_website' => ['nullable', 'string', 'max:150'],
            'kop_border_style' => ['nullable', 'in:double,single,none'],
            'kop_is_active' => ['nullable', 'boolean'],
            'kop_logo_left' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'remove_kop_logo_left' => ['nullable', 'boolean'],
            'kop_logo_right' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:2048'],
            'remove_kop_logo_right' => ['nullable', 'boolean'],
        ], [
            'mode.required' => 'Mode absensi wajib dipilih.',
            'tolerance_minutes.required' => 'Toleransi keterlambatan wajib diisi.',
            'tolerance_minutes.integer' => 'Toleransi keterlambatan harus berupa angka menit.',
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.mimes' => 'Format logo harus berupa png, jpg, jpeg, svg, atau webp.',
            'logo.max' => 'Ukuran file logo maksimal adalah 2MB.',
            'favicon.file' => 'File favicon harus berupa file yang valid.',
            'favicon.mimes' => 'Format favicon harus berupa ico, png, jpg, jpeg, svg, atau webp.',
            'favicon.max' => 'Ukuran file favicon maksimal adalah 1MB.',
            'kop_logo_left.image' => 'File Logo Kiri Kop harus berupa gambar.',
            'kop_logo_left.mimes' => 'Format Logo Kiri Kop harus berupa png, jpg, jpeg, svg, atau webp.',
            'kop_logo_left.max' => 'Ukuran Logo Kiri Kop maksimal 2MB.',
            'kop_logo_right.image' => 'File Logo Kanan Kop harus berupa gambar.',
            'kop_logo_right.mimes' => 'Format Logo Kanan Kop harus berupa png, jpg, jpeg, svg, atau webp.',
            'kop_logo_right.max' => 'Ukuran Logo Kanan Kop maksimal 2MB.',
        ]);

        $setting = AttendanceSetting::first() ?? new AttendanceSetting;
        $setting->mode = $validated['mode'];
        $setting->tolerance_minutes = $validated['tolerance_minutes'];
        if (isset($validated['school_name'])) {
            $setting->school_name = $validated['school_name'];
        }
        if (array_key_exists('npsn', $validated)) {
            $setting->npsn = $validated['npsn'];
        }
        if (isset($validated['level'])) {
            $setting->level = $validated['level'];
        }
        if (array_key_exists('school_address', $validated)) {
            $setting->school_address = $validated['school_address'];
        }
        if (array_key_exists('school_province', $validated)) {
            $setting->school_province = $validated['school_province'];
        }
        if (array_key_exists('school_city', $validated)) {
            $setting->school_city = $validated['school_city'];
        }
        if (array_key_exists('school_district', $validated)) {
            $setting->school_district = $validated['school_district'];
        }
        if (array_key_exists('school_village', $validated)) {
            $setting->school_village = $validated['school_village'];
        }

        // Simpan Data Kepala Madrasah (Data Guru/Kepala atau Input Manual)
        $previousHeadmasterId = $setting->headmaster_teacher_id;

        if (! empty($validated['headmaster_teacher_id'])) {
            $teacher = Teacher::with('user')->find($validated['headmaster_teacher_id']);
            if ($teacher) {
                if ($previousHeadmasterId && (int) $previousHeadmasterId !== (int) $teacher->id) {
                    SupervisiSupervisor::deactivateExKepala((int) $previousHeadmasterId);
                }

                $setting->headmaster_teacher_id = $teacher->id;
                $setting->card_principal_name = $teacher->user?->name ?? ($validated['card_principal_name'] ?? $setting->card_principal_name);
                $setting->card_principal_nip = $teacher->nip ?? ($validated['card_principal_nip'] ?? $setting->card_principal_nip);

                if (! $teacher->isKepala()) {
                    $teacher->assignments()->delete();
                    SchoolClass::where('homeroom_teacher_id', $teacher->id)->update(['homeroom_teacher_id' => null]);
                    $teacher->managedSavingsClasses()->sync([]);
                    $teacher->update([
                        'staff_type' => Teacher::STAFF_TYPE_KEPALA,
                        'is_petugas_mbg' => false,
                        'is_savings_officer' => false,
                        'savings_scope' => 'all',
                    ]);
                    $teacher->user?->update(['role' => 'kepala']);
                }

                SupervisiSupervisor::syncKepala($teacher);
            }
        } else {
            if ($previousHeadmasterId) {
                SupervisiSupervisor::deactivateExKepala((int) $previousHeadmasterId);
            }

            $setting->headmaster_teacher_id = null;
            if (array_key_exists('card_principal_name', $validated)) {
                $setting->card_principal_name = $validated['card_principal_name'];
            }
            if (array_key_exists('card_principal_nip', $validated)) {
                $setting->card_principal_nip = $validated['card_principal_nip'];
            }
        }

        // Simpan Data Kop Surat
        if (array_key_exists('kop_government_name', $validated)) {
            $setting->kop_government_name = $validated['kop_government_name'];
        }
        if (array_key_exists('kop_institution_name', $validated)) {
            $setting->kop_institution_name = $validated['kop_institution_name'];
        }
        if (array_key_exists('kop_school_name', $validated)) {
            $setting->kop_school_name = $validated['kop_school_name'];
        }
        if (array_key_exists('kop_address', $validated)) {
            $setting->kop_address = $validated['kop_address'];
        }
        if (array_key_exists('kop_postal_code', $validated)) {
            $setting->kop_postal_code = $validated['kop_postal_code'];
        }
        if (array_key_exists('kop_phone', $validated)) {
            $setting->kop_phone = $validated['kop_phone'];
        }
        if (array_key_exists('kop_email', $validated)) {
            $setting->kop_email = $validated['kop_email'];
        }
        if (array_key_exists('kop_website', $validated)) {
            $setting->kop_website = $validated['kop_website'];
        }
        if (isset($validated['kop_border_style'])) {
            $setting->kop_border_style = $validated['kop_border_style'];
        }
        $setting->kop_is_active = $request->boolean('kop_is_active', true);

        if ($request->hasFile('logo')) {
            $this->imageUploadService->deleteOldFile($setting->logo);
            $setting->logo = $this->imageUploadService->uploadAsWebp($request->file('logo'), 'logos');
        } elseif ($request->boolean('remove_logo')) {
            $this->imageUploadService->deleteOldFile($setting->logo);
            $setting->logo = null;
        }

        if ($request->hasFile('favicon')) {
            $this->imageUploadService->deleteOldFile($setting->favicon);
            $setting->favicon = $this->imageUploadService->uploadAsWebp($request->file('favicon'), 'favicons');
        } elseif ($request->boolean('remove_favicon')) {
            $this->imageUploadService->deleteOldFile($setting->favicon);
            $setting->favicon = null;
        }

        // Upload Logo Kiri Kop Surat
        if ($request->hasFile('kop_logo_left')) {
            $this->imageUploadService->deleteOldFile($setting->kop_logo_left);
            $setting->kop_logo_left = $this->imageUploadService->uploadAsWebp($request->file('kop_logo_left'), 'logos');
        } elseif ($request->boolean('remove_kop_logo_left')) {
            $this->imageUploadService->deleteOldFile($setting->kop_logo_left);
            $setting->kop_logo_left = null;
        }

        // Upload Logo Kanan Kop Surat
        if ($request->hasFile('kop_logo_right')) {
            $this->imageUploadService->deleteOldFile($setting->kop_logo_right);
            $setting->kop_logo_right = $this->imageUploadService->uploadAsWebp($request->file('kop_logo_right'), 'logos');
        } elseif ($request->boolean('remove_kop_logo_right')) {
            $this->imageUploadService->deleteOldFile($setting->kop_logo_right);
            $setting->kop_logo_right = null;
        }

        $setting->save();

        if (! empty($validated['level'])) {
            // Sinkronisasi jenjang ke seluruh rombel/kelas sebagai sumber data utama
            SchoolClass::query()->update(['level' => $validated['level']]);
        }

        if (! empty($validated['active_academic_year_id'])) {
            AcademicYear::query()->update(['is_active' => false]);
            AcademicYear::where('id', $validated['active_academic_year_id'])->update(['is_active' => true]);
        }

        $params = $request->filled('tab') ? ['tab' => $request->input('tab')] : [];

        return redirect()->route('admin.settings.index', $params)
            ->with('success', 'Pengaturan sistem, profil lembaga, dan kop surat berhasil disimpan.');
    }
}
