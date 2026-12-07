<?php

use App\Http\Controllers\Admin\AcademicCalendarController;
use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\ApiClientController;
use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentController;
use App\Http\Controllers\Admin\AttendanceReportController;
use App\Http\Controllers\Admin\AttendanceUploadController;
use App\Http\Controllers\Admin\DatabaseMaintenanceController;
use App\Http\Controllers\Admin\EffectiveWeekController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\MbgUserManagementController;
use App\Http\Controllers\Admin\QrGeneratorController;
use App\Http\Controllers\Admin\SavingsController as AdminSavingsController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ScheduleSlotController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudentCardController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentDuplicateCheckController;
use App\Http\Controllers\Admin\StudentPromotionController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeachingJournalController as AdminTeachingJournalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\ManualAttendanceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Dashboard Administrator
Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

// Master Data Guru
Route::get('teachers/template', [TeacherController::class, 'downloadTemplate'])->name('teachers.template');
Route::post('teachers/import', [TeacherController::class, 'importExcel'])->name('teachers.import');
Route::get('teachers/{teacher}/assignments', [TeacherController::class, 'getAssignments'])->name('teachers.assignments');
Route::match(['post', 'patch'], 'teachers/{teacher}/assignments', [TeacherController::class, 'updateAssignments'])->name('teachers.assignments.update');
Route::match(['post', 'patch'], 'teachers/{teacher}/savings-assignment', [TeacherController::class, 'updateSavingsAssignment'])->name('teachers.savings-assignment');
Route::patch('teachers/{teacher}/toggle-savings-officer', [TeacherController::class, 'toggleSavingsOfficer'])->name('teachers.toggle-savings-officer');
Route::post('teachers/{teacher}/impersonate', [ImpersonationController::class, 'start'])->name('teachers.impersonate');
Route::resource('teachers', TeacherController::class)->except(['create', 'show']);

// Master Data Kelas
Route::get('classes/transfer', [SchoolClassController::class, 'transferView'])->name('classes.transfer');
Route::post('classes/transfer', [SchoolClassController::class, 'executeTransfer'])->name('classes.transfer.store');
Route::get('classes/{class}/transfer-data', [SchoolClassController::class, 'getTransferData'])->name('classes.transfer-data');
Route::get('classes/{class}/students', [SchoolClassController::class, 'students'])->name('classes.students');
Route::get('classes/{class}/students/template', [SchoolClassController::class, 'downloadStudentsTemplate'])->name('classes.students.template');
Route::post('classes/{class}/students/import', [SchoolClassController::class, 'importStudentsExcel'])->name('classes.students.import');
Route::post('classes/sync-sis', [SchoolClassController::class, 'syncFromSis'])->name('classes.sync-sis');
Route::resource('classes', SchoolClassController::class)->except(['create', 'edit', 'show']);

// Kenaikan Kelas & Kelulusan Siswa
Route::prefix('students/promotion')->name('students.promotion.')->group(function () {
    Route::get('/', [StudentPromotionController::class, 'index'])->name('index');
    Route::post('/process', [StudentPromotionController::class, 'promote'])->name('process');
    Route::post('/copy-classes', [StudentPromotionController::class, 'copyClasses'])->name('copy-classes');
    Route::post('/quick-class', [StudentPromotionController::class, 'quickStoreClass'])->name('quick-class');
});

// Kartu Pelajar Siswa
Route::get('students/cards/settings', [StudentCardController::class, 'settings'])->name('students.cards.settings');
Route::match(['put', 'post'], 'students/cards/settings', [StudentCardController::class, 'updateSettings'])->name('students.cards.settings.update');
Route::get('students/cards', [StudentCardController::class, 'index'])->name('students.cards');
Route::get('students/card', function (Request $request) {
    return redirect()->route('admin.students.cards', $request->query());
})->name('students.card');
Route::match(['get', 'post'], 'students/cards/print', [StudentCardController::class, 'print'])->name('students.cards.print');
Route::get('students/{student}/card', [StudentCardController::class, 'single'])->whereNumber('student')->name('students.card.single');
Route::get('students/{student}/card-preview', [StudentCardController::class, 'preview'])->whereNumber('student')->name('students.card.preview');

// Pengecekan Duplikat NIS Siswa (Verifikasi Manual Admin)
Route::prefix('students/cek-duplikat')->name('students.cek-duplikat.')->group(function () {
    Route::get('/', [StudentDuplicateCheckController::class, 'index'])->name('index');
    Route::post('/scan', [StudentDuplicateCheckController::class, 'scan'])->name('scan');
    Route::put('/{conflict}/resolve', [StudentDuplicateCheckController::class, 'resolve'])->name('resolve');
    Route::delete('/{conflict}', [StudentDuplicateCheckController::class, 'destroy'])->name('destroy');
});

// Master Data Siswa & Mata Pelajaran
Route::get('students/print', [StudentController::class, 'print'])->name('students.print');
Route::get('students/template', [StudentController::class, 'downloadTemplate'])->name('students.template');
Route::post('students/import', [StudentController::class, 'importExcel'])->name('students.import');
Route::post('students/sync-sis', [StudentController::class, 'syncFromSis'])->name('students.sync-sis');
Route::get('students/sync-sis-stream', [StudentController::class, 'syncFromSisStream'])->name('students.sync-sis-stream');
Route::post('students/{student}/reset-password', [StudentController::class, 'resetPassword'])->whereNumber('student')->name('students.reset-password');
Route::patch('students/{student}/audit', [StudentController::class, 'updateAuditStatus'])->whereNumber('student')->name('students.audit');
Route::post('students/{id}/restore', [StudentController::class, 'restore'])->whereNumber('id')->name('students.restore');
Route::delete('students/{id}/force-delete', [StudentController::class, 'forceDelete'])->whereNumber('id')->name('students.force-delete');
Route::resource('students', StudentController::class)->except(['create', 'show'])->whereNumber('student');
Route::post('subjects/sync', [SubjectController::class, 'sync'])->name('subjects.sync');
Route::resource('subjects', SubjectController::class)->except(['create', 'edit', 'show']);

// Template Slot Jam KBM (Integrasi Schedules)
Route::get('schedules/slots', [ScheduleSlotController::class, 'index'])->name('schedules.slots.index');
Route::post('schedules/slots', [ScheduleSlotController::class, 'store'])->name('schedules.slots.store');
Route::post('schedules/slots/reset-default', [ScheduleSlotController::class, 'resetDefault'])->name('schedules.slots.reset-default');
Route::post('schedules/toggle-homeroom-access', [ScheduleController::class, 'toggleHomeroomAccess'])->name('schedules.toggle-homeroom-access');
Route::post('schedules/set-homeroom-deadline', [ScheduleController::class, 'setHomeroomDeadline'])->name('schedules.set-homeroom-deadline');

// Jadwal Pelajaran (Admin)
Route::resource('schedules', ScheduleController::class)->except(['create', 'edit', 'show']);

// Manajemen Tahun Ajaran
Route::post('academic-years', [AcademicYearController::class, 'store'])->name('academic-years.store');
Route::put('academic-years/{academicYear}', [AcademicYearController::class, 'update'])->name('academic-years.update');
Route::delete('academic-years/{academicYear}', [AcademicYearController::class, 'destroy'])->name('academic-years.destroy');
Route::patch('academic-years/{academicYear}/toggle', [AcademicYearController::class, 'toggleStatus'])->name('academic-years.toggle');

// Manajemen Kalender Hari Libur
Route::get('holidays', [HolidayController::class, 'index'])->name('holidays.index');
Route::post('holidays/sync', [HolidayController::class, 'sync'])->name('holidays.sync');
Route::post('holidays', [HolidayController::class, 'store'])->name('holidays.store');
Route::patch('holidays/{holiday}/toggle', [HolidayController::class, 'toggleActive'])->name('holidays.toggle');
Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

// Manajemen Kalender Pendidikan
Route::prefix('academic-calendar')->name('academic-calendar.')->group(function () {
    Route::get('/', [AcademicCalendarController::class, 'index'])->name('index');
    Route::get('/template/download', [AcademicCalendarController::class, 'downloadTemplate'])->name('template.download');
    Route::post('/import', [AcademicCalendarController::class, 'importExcel'])->name('import');
    Route::post('/pdf', [AcademicCalendarController::class, 'uploadPdf'])->name('pdf.upload');
    Route::delete('/pdf', [AcademicCalendarController::class, 'deletePdf'])->name('pdf.destroy');
    Route::post('/store', [AcademicCalendarController::class, 'store'])->name('store');
    Route::put('/{calendar}', [AcademicCalendarController::class, 'update'])->name('update');
    Route::delete('/{calendar}', [AcademicCalendarController::class, 'destroy'])->name('destroy');
});

// Analisis Minggu Efektif
Route::prefix('effective-weeks')->name('effective-weeks.')->group(function () {
    Route::get('/', [EffectiveWeekController::class, 'index'])->name('index');
    Route::get('/print', [EffectiveWeekController::class, 'print'])->name('print');
});

// Laporan Presensi Siswa
Route::get('reports/attendance', [AttendanceReportController::class, 'index'])->name('reports.attendance');
Route::get('reports/attendance/export', [AttendanceReportController::class, 'exportExcel'])->name('reports.attendance.export');

// Monitoring & Manajemen Jurnal Kegiatan Guru
Route::get('teaching-journals/print', [AdminTeachingJournalController::class, 'print'])->name('teaching-journals.print');
Route::resource('teaching-journals', AdminTeachingJournalController::class)->only(['index', 'show', 'destroy']);

// Pengaturan Sistem Absensi
Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

// Pemeliharaan & Pengarsipan Database
Route::get('database-maintenance/preview/{academicYear}', [DatabaseMaintenanceController::class, 'preview'])->name('database.preview');
Route::post('database-maintenance/archive', [DatabaseMaintenanceController::class, 'archive'])->name('database.archive');
Route::post('database-maintenance/restore', [DatabaseMaintenanceController::class, 'restore'])->name('database.restore');
Route::post('database-maintenance/optimize', [DatabaseMaintenanceController::class, 'optimize'])->name('database.optimize');
Route::middleware('role:admin')->group(function () {
    Route::post('database-maintenance/backup', [DatabaseMaintenanceController::class, 'backupNow'])->name('database.backup');
    Route::get('database-maintenance/backup/{filename}', [DatabaseMaintenanceController::class, 'downloadBackup'])
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('database.backup.download');
});

// Presensi Manual & Upload Siswa (Admin)
Route::get('attendances/manual', [ManualAttendanceController::class, 'admin'])->name('attendances.manual');
Route::post('attendances/manual', [ManualAttendanceController::class, 'store'])->name('attendances.manual.store');
Route::get('attendances/template', [AttendanceUploadController::class, 'downloadTemplate'])->name('attendances.template');
Route::post('attendances/upload', [AttendanceUploadController::class, 'upload'])->name('attendances.upload');
Route::get('attendances/batches', [AttendanceUploadController::class, 'batches'])->name('attendances.batches');
Route::post('attendances/monthly-fill', [ManualAttendanceController::class, 'monthlyFill'])->name('attendances.monthly-fill');

// Manajemen & Monitoring Tabungan Siswa (Admin)
Route::get('savings', [AdminSavingsController::class, 'index'])->name('savings.index');
Route::get('savings/export', [AdminSavingsController::class, 'exportExcel'])->name('savings.export');
Route::get('savings/receipt/{transaction}', [AdminSavingsController::class, 'receipt'])->name('savings.receipt');
Route::post('savings/transactions/{transaction}/correct', [AdminSavingsController::class, 'correct'])->name('savings.transactions.correct');
Route::get('savings/classes/{class}/students', [AdminSavingsController::class, 'classStudents'])->name('savings.class-students');

// Pusat Integrasi API SIS-EMIS
Route::prefix('api-clients')->name('api-clients.')->group(function () {
    Route::get('/', [ApiClientController::class, 'index'])->name('index');
    Route::post('/save-config', [ApiClientController::class, 'saveConfig'])->name('save-config');
    Route::post('/test-connection', [ApiClientController::class, 'testConnection'])->name('test-connection');
    Route::post('/sync-classes', [ApiClientController::class, 'syncClasses'])->name('sync-classes');
    Route::post('/sync-students', [ApiClientController::class, 'syncStudents'])->name('sync-students');
    Route::get('/sync-students-stream', [ApiClientController::class, 'syncStudentsStream'])->name('sync-students-stream');
});

// QR Generator
Route::get('qr-generator/{qrGenerator}/download/{format}', [QrGeneratorController::class, 'download'])->name('qr-generator.download');
Route::resource('qr-generator', QrGeneratorController::class);

// Monitoring & Kontrol Penilaian Sumatif (Admin)
Route::prefix('penilaian')->name('penilaian.')->group(function () {
    Route::get('/', [AdminAssessmentController::class, 'index'])->name('index');
    Route::get('/{package}', [AdminAssessmentController::class, 'show'])->name('show');
    Route::patch('/{package}/unlock', [AdminAssessmentController::class, 'unlock'])->name('unlock');
    Route::delete('/{package}', [AdminAssessmentController::class, 'destroy'])->name('destroy');
    Route::get('/{package}/export', [AdminAssessmentController::class, 'exportExcel'])->name('export');
    Route::get('/{package}/cetak', [AdminAssessmentController::class, 'printPdf'])->name('print');
});

// Manajemen Akun Petugas MBG (Admin)
Route::resource('petugas-mbg', MbgUserManagementController::class)->except(['create', 'show', 'edit']);
