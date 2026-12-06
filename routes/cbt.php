<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Cbt\AnalisisSoalController;
use App\Http\Controllers\Cbt\BankSoalController;
use App\Http\Controllers\Cbt\CbtPortalController;
use App\Http\Controllers\Cbt\CetakController;
use App\Http\Controllers\Cbt\JadwalCbtController;
use App\Http\Controllers\Cbt\KoreksiController;
use App\Http\Controllers\Cbt\MonitoringStatusController;
use App\Http\Controllers\Cbt\NilaiController;
use App\Http\Controllers\Cbt\QuestionController;
use App\Http\Controllers\Cbt\RekapController;
use App\Http\Controllers\Cbt\SiswaExamController;
use App\Http\Controllers\Cbt\TokenController;
use App\Http\Controllers\Cbt\UserLockoutController;
use App\Http\Middleware\EnsureKepalaMonitoring;
use App\Http\Middleware\EnsurePanitiaUjian;
use Illuminate\Support\Facades\Route;

// Alias Login Mode CBT-Only (Tamu / Guest)
Route::middleware('guest')->group(function () {
    Route::get('/cbt/login', [AuthController::class, 'showCbtLoginForm'])->name('cbt.login');
});

// Buka Kunci Rate Limiter Login (Khusus Admin & Panitia Ujian; Kepala/Guru Non-Panitia/Siswa ditolak)
Route::post('/cbt/users/unlock', [UserLockoutController::class, 'unlock'])
    ->middleware(['auth', EnsurePanitiaUjian::class, EnsureKepalaMonitoring::class])
    ->name('cbt.users.unlock');

// Panel Manajemen CBT (Admin, Panitia Ujian, Guru, & Kepala Madrasah [Read-Only])
Route::middleware(['auth', 'cbt.manage', EnsureKepalaMonitoring::class])
    ->prefix('cbt/manage')
    ->name('cbt.manage.')
    ->group(function () {
        Route::get('/', [CbtPortalController::class, 'manageIndex'])->name('index');

        Route::get('bank-soal/{bank}/template', [BankSoalController::class, 'downloadTemplate'])
            ->name('bank-soal.template');
        Route::get('bank-soal/{bank}/template-word', [BankSoalController::class, 'downloadWordTemplate'])
            ->name('bank-soal.template-word');
        Route::post('bank-soal/{bank}/publish', [BankSoalController::class, 'publish'])
            ->name('bank-soal.publish');
        Route::get('bank-soal/{bank}/import', [BankSoalController::class, 'importForm'])
            ->name('bank-soal.import');
        Route::post('bank-soal/{bank}/import/preview', [BankSoalController::class, 'importPreview'])
            ->name('bank-soal.import.preview');
        Route::post('bank-soal/{bank}/import/publish', [BankSoalController::class, 'importPublish'])
            ->name('bank-soal.import.publish');
        Route::delete('bank-soal/{bank}/import', [BankSoalController::class, 'importCancel'])
            ->name('bank-soal.import.cancel');
        Route::get('bank-soal/{bank}/soal/create', [QuestionController::class, 'create'])
            ->name('bank-soal.questions.create');
        Route::get('bank-soal/{bank}/soal/{question}/edit', [QuestionController::class, 'edit'])
            ->name('bank-soal.questions.edit');
        Route::post('bank-soal/{bank}/questions', [QuestionController::class, 'store'])
            ->name('bank-soal.questions.store');
        Route::put('bank-soal/{bank}/questions/{question}', [QuestionController::class, 'update'])
            ->name('bank-soal.questions.update');
        Route::delete('bank-soal/{bank}/questions/{question}', [QuestionController::class, 'destroy'])
            ->name('bank-soal.questions.destroy');
        Route::resource('bank-soal', BankSoalController::class)
            ->parameters(['bank-soal' => 'bank']);

        // Fase 3B: Jadwal CBT, Token Ujian & Monitoring Pengawas
        Route::post('jadwal/{jadwal}/toggle', [JadwalCbtController::class, 'toggleActive'])
            ->name('jadwal.toggle');
        Route::resource('jadwal', JadwalCbtController::class)
            ->except(['show'])
            ->parameters(['jadwal' => 'jadwal']);

        Route::get('token', [TokenController::class, 'index'])->name('token.index');
        Route::post('token/generate', [TokenController::class, 'generate'])->name('token.generate');

        Route::get('monitoring', [MonitoringStatusController::class, 'index'])->name('monitoring.index');
        Route::get('monitoring/live', [MonitoringStatusController::class, 'live'])->name('monitoring.live');
        Route::post('monitoring/action', [MonitoringStatusController::class, 'applyAction'])->name('monitoring.action');

        // Fase 3C: Nilai, Koreksi, Katrol, Analisis Butir, Rekap & Cetak
        Route::get('nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::post('nilai/{schedule}/recalculate', [NilaiController::class, 'recalculate'])->name('nilai.recalculate');
        Route::post('nilai/{schedule}/katrol', [NilaiController::class, 'katrol'])->name('nilai.katrol');
        Route::post('nilai/{schedule}/katrol/preview', [NilaiController::class, 'previewKatrol'])->name('nilai.katrol.preview');
        Route::post('nilai/{schedule}/katrol/reset', [NilaiController::class, 'resetKatrol'])->name('nilai.katrol.reset');
        Route::get('nilai/{schedule}/export', [NilaiController::class, 'export'])->name('nilai.export');
        Route::get('nilai/{schedule}/export-remedial', [NilaiController::class, 'exportRemedial'])->name('nilai.export-remedial');

        Route::get('koreksi/{schedule}/by-question', [KoreksiController::class, 'byQuestion'])->name('koreksi.by-question');
        Route::post('koreksi/{schedule}/by-question', [KoreksiController::class, 'storeByQuestion'])->name('koreksi.by-question.store');
        Route::get('koreksi/{schedule}/{student}', [KoreksiController::class, 'show'])->name('koreksi.show');
        Route::post('koreksi/{schedule}/{student}', [KoreksiController::class, 'store'])->name('koreksi.store');

        Route::get('analisis', [AnalisisSoalController::class, 'index'])->name('analisis.index');
        Route::get('analisis/{schedule}/export', [AnalisisSoalController::class, 'export'])->name('analisis.export');
        Route::post('analisis/{schedule}/flag/{question}', [AnalisisSoalController::class, 'flagQuestion'])->name('analisis.flag');
        Route::post('analisis/{schedule}/regrade/{question}', [AnalisisSoalController::class, 'regradeQuestion'])->name('analisis.regrade');

        Route::get('rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('rekap/leger', [RekapController::class, 'leger'])->name('rekap.leger');
        Route::get('rekap/leger/export', [RekapController::class, 'exportLeger'])->name('rekap.leger.export');
        Route::post('rekap/schedule/{schedule}/lock', [RekapController::class, 'lockSchedule'])->name('rekap.lock');
        Route::post('rekap/schedule/{schedule}/unlock', [RekapController::class, 'unlockSchedule'])->name('rekap.unlock');
        Route::post('rekap', [RekapController::class, 'store'])->name('rekap.store');
        Route::get('rekap/{recap}', [RekapController::class, 'show'])->name('rekap.show');
        Route::post('rekap/{recap}/katrol', [RekapController::class, 'katrol'])->name('rekap.katrol');
        Route::get('rekap/{recap}/export', [RekapController::class, 'export'])->name('rekap.export');
        Route::delete('rekap/{recap}', [RekapController::class, 'destroy'])->name('rekap.destroy');

        Route::prefix('cetak')->name('cetak.')->group(function () {
            Route::get('nilai/{schedule}', [CetakController::class, 'nilai'])->name('nilai');
            Route::get('koreksi/{schedule}/{student}', [CetakController::class, 'koreksi'])->name('koreksi');
            Route::get('analisis/{schedule}', [CetakController::class, 'analisis'])->name('analisis');
            Route::get('berita-acara/{schedule}', [CetakController::class, 'beritaAcara'])->name('berita-acara');
            Route::get('dkn/{schoolClass}', [CetakController::class, 'dkn'])->name('dkn');
        });
    });

// Portal Ujian CBT Siswa (Siswa Aktif)
Route::middleware(['auth', 'cbt.student'])
    ->prefix('cbt/siswa')
    ->name('cbt.siswa.')
    ->group(function () {
        Route::get('/', [CbtPortalController::class, 'siswaIndex'])->name('index');

        Route::get('/ujian/{schedule}/konfirmasi', [SiswaExamController::class, 'konfirmasi'])->name('ujian.konfirmasi');
        Route::post('/ujian/{schedule}/validate', [SiswaExamController::class, 'validasiSiswa'])->name('ujian.validate');
        Route::get('/ujian/{schedule}/kerjakan', [SiswaExamController::class, 'kerjakan'])->name('ujian.kerjakan');
        Route::get('/ujian/{schedule}/question/{aliasNumber}', [SiswaExamController::class, 'loadQuestion'])->whereNumber('aliasNumber')->name('ujian.question');
        Route::post('/ujian/{schedule}/answer', [SiswaExamController::class, 'saveAnswer'])->name('ujian.answer');
        Route::post('/ujian/{schedule}/sync-answers', [SiswaExamController::class, 'syncAnswers'])->name('ujian.sync-answers');
        Route::post('/ujian/{schedule}/leave', [SiswaExamController::class, 'leaveExam'])->name('ujian.leave');
        Route::post('/ujian/{schedule}/finish', [SiswaExamController::class, 'finishExam'])->name('ujian.finish');
        Route::get('/ujian/{schedule}/hasil', [SiswaExamController::class, 'hasil'])->name('ujian.hasil');
    });
