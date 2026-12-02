# Ponytail Audit — `feat/cbt-module` (CBT Module)

**What this repo does:** This is the CBT (Computer-Based Test) module of a school attendance and exam portal (`absensi-laravel`). Teachers manage question banks, import Excel/Word questions, schedule exams, monitor live sessions, grade essays, and print reports; students confirm attendance, take timed exams in the browser, and view results.
**Assumed load:** 1–50 teachers/proctors and 50–500 concurrent students taking exams on a single Laravel + MySQL server.

---

## Must fix

1. **`religion_filter = "Umum"` hides all CBT exams from students** (`app/Services/Cbt/ExamEligibilityService.php:L89-95`)
   - **What this is:** Filters active CBT schedules so religion-specific banks only appear to students of that religion.
   - **Problem:** It only treats `''`, `'-'`, and `'0'` as "all students". When a teacher types `"Umum"` or `"Semua"` into the free-text `Filter Agama` input on `_form.blade.php`, the service compares `'umum' !== 'islam'` (or `null`) and hides the exam from every student.
   - **Fix:** Treat `['', '-', '0', 'umum', 'semua']` (lowercased) as unfiltered in `ExamEligibilityService`. One array check, nothing else changes.
   - **If we skip it:** Any bank marked `Umum` silently disappears from `/cbt/siswa` with "Belum ada jadwal ujian CBT yang aktif".

2. **Double-submit on `finishExam` can log duplicate finish events and double-run scoring** (`app/Http/Controllers/Cbt/SiswaExamController.php:L348-398`)
   - **What this is:** Marks the student's exam duration as finished, writes a finish log, and computes the score.
   - **Problem:** It reads `$duration->status` and updates it without a database transaction or row lock (`lockForUpdate()`). Two quick clicks or a slow network retry can both pass `status !== STATUS_FINISHED`, insert two `LOG_TYPE_FINISH` rows, and run `ScoringService` twice.
   - **Fix:** Wrap the status check, update, and `CbtExamLog::create` inside `DB::transaction()` with `->lockForUpdate()` on `$duration`, then run `ScoringService` after or inside it.
   - **If we skip it:** Under real exam finish traffic, students get duplicate finish logs and concurrent score writes.

3. **Draft question banks can go live to students before `publish()`** (`app/Services/Cbt/ExamEligibilityService.php:L68-71`)
   - **What this is:** Checks whether a scheduled bank is allowed to be shown to students.
   - **Problem:** It checks `$bank->is_active` but ignores `$bank->is_questions_ready`. A bank still in `Draft` (incomplete quotas or 0 questions) shows up on `/cbt/siswa` as soon as a schedule links to it.
   - **Fix:** Check `if (! $bank || ! $bank->is_active || ! $bank->is_questions_ready) { return false; }` (or enforce `is_questions_ready` when linking a bank in `JadwalCbtController`).
   - **If we skip it:** Students can enter an unfinished exam with missing questions or 0% weight.

4. **Unbounded `answer` payload in `saveAnswer`** (`app/Http/Controllers/Cbt/SiswaExamController.php:L287-307`)
   - **What this is:** Saves each student answer via `POST /cbt/siswa/ujian/{schedule}/answer`.
   - **Problem:** `'answer' => ['nullable']` has no type or size limit. A student can POST a megabyte-sized nested JSON payload into `cbt_student_questions.student_answer`, slowing down scoring, exports, and `koreksi/show`.
   - **Fix:** Validate `answer` as `['nullable', 'array']` (with max keys/depth or `max:65535` serialized size check) matching the 5 question types.
   - **If we skip it:** A single crafted request can bloat the database and slow down `KoreksiController` and `ScoringService`.

---

## Should fix

5. **Dead endpoint `classesByLevel` has the broken level query and zero callers** (`app/Http/Controllers/Cbt/BankSoalController.php:L198-225`, `routes/cbt.php:L38-39`)
   - **What this is:** Returns classes filtered by `where('level', $validated['level'])` as JSON.
   - **Problem:** `_form.blade.php` now preloads all active classes and filters in JS, so nothing in `app/`, `resources/`, or `tests/` calls `bank-soal.classes-by-level`. Worse, `where('level', 'MI')` returns `[]` when `school_classes.level` holds `'4'`/`'5'`/`'6'`.
   - **Fix:** Delete `classesByLevel()` and its route in `routes/cbt.php`.
   - **If we skip it:** Dead code stays maintained and returns empty results if anything ever hits it.

6. **Duplicated preview-row validation and media tracking in `QuestionImportService`** (`app/Services/Cbt/QuestionImportService.php:L460-535` & `L540-585`)
   - **What this is:** `buildPreviewRow()` (flat 11-column Excel/Word) and `buildGarudaPreviewRow()` (GarudaCBT `rowspan` Word) both validate payloads and collect `$storedPaths`.
   - **Problem:** Both methods duplicate the exact same `validateQuestionPayload()` try/catch, `$storedPaths` loop, and return array shape in a 1,076-line service.
   - **Fix:** Extract one private `finalizePreviewRow(...)` helper shared by both builders.
   - **If we skip it:** Any future change to preview validation or media tracking must be edited in two places.

7. **Image-only Menjodohkan options render blank in `koreksi/show.blade.php`** (`resources/views/cbt/koreksi/show.blade.php:L94-110`)
   - **What this is:** Formats Menjodohkan `pairs` into readable `Row → Col` lines for teachers during manual grading.
   - **Problem:** It runs `strip_tags()` on `rows.*.html` and `cols.*.html`. If a row or column is an image (`<img src="...">`) with no text, `strip_tags` returns `""`, rendering `→ ` with nothing visible.
   - **Fix:** Fall back to `strtoupper($key)` (or `[Gambar]`) when `trim(strip_tags(...)) === ''` and `str_contains($html, '<img')`.
   - **If we skip it:** Teachers grading image-based matching questions cannot tell which image a student paired.

8. **No automated test for `BankSoalController::show` class-level edge cases & `MonitoringStatusController` quick actions** (`tests/Feature/CbtBankSoalModuleTest.php`, `tests/Feature/CbtExamRunnerModuleTest.php`)
   - **What this is:** Feature test coverage for the CBT management and runner flows.
   - **Problem:** `ExamEligibilityService` with `religion_filter = 'Umum'` and `SiswaExamController::finishExam` concurrent/repeat calls have no test that fails when they break.
   - **Fix:** Add one small feature test for `religion_filter = 'Umum'` eligibility and one for double `finishExam` idempotency.
   - **If we skip it:** Regressions in student exam visibility or duplicate finish logs can ship unnoticed.

---

## Nice to have

9. **Keep one canonical Word template instead of two** (`public/vendor/cbt/templates/format_soal.docx`, `format_soal_akm.docx`)
   - **What this is:** Static `.docx` templates served by `BankSoalController::downloadWordTemplate()`.
   - **Problem:** `format_soal.docx` (120 KB) is an older PG/Esai subset of `format_soal_akm.docx` (75 KB, all 5 types). Maintaining two buttons and two binaries adds UI clutter for beginners.
   - **Fix:** Keep `format_soal_akm.docx` as the single **Template Word** (and remove `format_soal.docx` + the `?variant=klasik` branch if teachers do not need the legacy file).
   - **If we skip it:** Minor extra disk/UI noise (`120 KB` + 1 extra button).

10. **Clean up unused JS/route helpers in `cbt/bank-soal/show.blade.php` & `monitoring/index.blade.php` inline `<style>`** (`resources/views/cbt/monitoring/index.blade.php:L5-16`)
    - **What this is:** Inline `<style>` block for `dialog:modal` and `dialog::backdrop` inside `monitoring/index.blade.php`.
    - **Problem:** If other CBT pages later adopt native `<dialog>`, duplicating those rules per Blade file drifts.
    - **Fix:** Move the 8-line `dialog:modal` / `dialog::backdrop` rule to `resources/css/app.css` once a second `<dialog>` is added.
    - **If we skip it:** No runtime impact; only one page uses `<dialog>` today.

---

## Summary
- **Verdict:** Fix **#1** (`religion_filter = "Umum"`), **#2** (`finishExam` transaction lock), and **#3** (`is_questions_ready` check) before live student exams.
- **Lean:** `-40 lines` possible (`classesByLevel` removal + shared `finalizePreviewRow` helper), `-120 KB` binary if `format_soal.docx` is dropped.
- **Not checked:** Runtime load/profiling against a 500-student live MySQL instance, `cbt/cetak/*.blade.php` PDF templates, and `cbt/rekap/*` / `cbt/analisis/*` view rendering in a real browser.
