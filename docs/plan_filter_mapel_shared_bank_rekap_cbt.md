# Implementation Plan: Filter Mata Pelajaran & Logika Shared Bank Soal Lintas Guru pada `/cbt/manage/rekap`

**Target Repositori:** [`giehotz/absensi-laravel`](https://github.com/giehotz/absensi-laravel) — Branch `feat/cbt-module` **Prinsip:** Laravel Best Practices (Service Scoping Terpusat, Policy Authorization, Form Request, Anti-N+1, Zero IDOR) **Berkas Rujukan Utama:** [`routes/cbt.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/routes/cbt.php), [`RekapController.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/app/Http/Controllers/Cbt/RekapController.php), [`Teacher.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/app/Models/Teacher.php), [`TeacherAssignment.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/app/Models/TeacherAssignment.php), [`CbtRecap.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/app/Models/Cbt/CbtRecap.php), [`resources/views/cbt/rekap/index.blade.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/resources/views/cbt/rekap/index.blade.php)

## 1. Analisis Kondisi Kode Saat Ini & Masalah Utama

Berdasarkan pembacaan kode pada branch `feat/cbt-module`:

1. **`RekapController@index()` belum memiliki filter `subject_id` (Mata Pelajaran) maupun `school_class_id` (Rombel)** — satu-satunya filter GET saat ini adalah `periode_id`.

2. **Pembatasan akses Guru saat ini memakai `where('teacher_id', $user->teacher->id)`** pada `CbtRecap`. Pola ini **rusak** ketika 1 Bank Soal & 1 Jadwal CBT tingkat dipakai bersama oleh beberapa guru pada rombel berbeda di tingkat yang sama:

   * **Contoh nyata:** Matematika Kelas 4 memakai 1 Bank Soal (pembuat: **Guru A**). Di `teacher_assignments`, **Guru A** mengampu Matematika di `4A & 4B`, sedangkan **Guru B** mengampu Matematika di `4C`.

   * Karena `cbt_recaps.teacher_id` hanya menyimpan ID pembuat Bank Soal (**Guru A**), maka **Guru B sama sekali tidak melihat Rekap Matematika Kelas 4C** di `/cbt/manage/rekap`.

   * Sebaliknya, jika dibuka hanya berdasarkan `subject_id` tanpa pembatasan rombel, **Guru B** berisiko melihat, mengekspor, atau mengkatrol nilai siswa `4A & 4B` milik **Guru A** (kebocoran data & celah IDOR).

## 2. Desain Logika Bisnis: Shared Bank Soal Antar Guru pada Tingkat yang Sama

### 2.1 Aturan Tampilan Dropdown Filter Mata Pelajaran (`subject_id`)

| Peran Pengguna | Mode Penugasan (`Teacher::hasTeachingRestrictions()`) | Mata Pelajaran yang Tampil di Filter | 
| ----- | ----- | ----- | 
| **Admin, Panitia Ujian, Kepala** | — | Semua `Subject` yang memiliki arsip `CbtRecap` (atau semua mapel aktif pada periode terpilih). | 
| **Guru** | **Dibatasi Khusus** (`assignments()->exists() === true`) | **Hanya** `Subject` yang tercatat di `$teacher->assignedSubjects()` (`teacher_assignments`). | 
| **Guru** | **Bebas / Fleksibel** (`assignments()->exists() === false`) | `Subject` dari rekap yang dapat diakses guru tersebut (pembuat bank soal atau rombel di `$teacher->getAccessibleClassIds()`). | 

### 2.2 Aturan Visibilitas Baris `CbtRecap` (Irisan Mapel + Rombel)

Gantikan `where('teacher_id', ...)` dengan aturan **Irisan Mapel & Rombel**:

* Sebuah baris `CbtRecap` **tampil** untuk Guru (mode Dibatasi Khusus) jika dan hanya jika:

  1. `cbt_recaps.subject_id` ada di `teacher_assignments` milik guru tersebut, **DAN**

  2. Terdapat **minimal 1 rombel (`school_class_id`) yang beririsan** antara rombel penugasan guru untuk `subject_id` tersebut (`teacher_assignments.school_class_id`) dengan rombel peserta yang tercatat di `CbtRecap` (via relasi `scores` -> `student.school_class_id` atau kolom kelas pada `cbt_recap_scores`).

* **Hasil pada contoh Matematika Kelas 4 (`4A, 4B` = Guru A; `4C` = Guru B):**

  * **Guru A** melihat baris `Matematika — Kelas 4` dengan **cakupan otomatis `4A, 4B`** (jumlah siswa & skor hanya dari `4A, 4B`).

  * **Guru B** **juga melihat** baris `Matematika — Kelas 4` dengan **cakupan otomatis `4C`** (jumlah siswa & skor hanya dari `4C`) + badge **`Bank Bersama (Pembuat: Guru A)`**.

  * **Guru C** (Bahasa Indonesia `4A–4C`) **tidak melihat** rekap Matematika.

  * **Guru D** (Matematika `5A`) **tidak melihat** rekap Matematika Kelas 4 karena tidak ada irisan rombel.

### 2.3 Cara Menampilkan Identitas Mapel & Pengampu di UI `/cbt/manage/rekap`

Agar tampilan tetap jernih ketika 1 mapel pada tingkat yang sama diampu oleh lebih dari 1 guru:

* **Untuk Guru:**

  * Judul baris menampilkan **Nama Mapel + Nama Ujian/Tingkat** (mis. `Matematika — PAS Ganjil Kelas 4`).

  * Kolom **Rombel & Jumlah Peserta** hanya menampilkan rombel yang diampunya (mis. `4C · 24 siswa`) — bukan total 72 siswa dari `4A+4B+4C`.

  * Jika `cbt_recaps.teacher_id !== $user->teacher->id`, tampilkan badge informatif **`Bank Soal Bersama · Pembuat: [Nama Guru Pembuat]`**.

* **Untuk Admin / Panitia / Kepala:**

  * Menampilkan **semua rombel** dalam rekap (`4A, 4B, 4C · 72 siswa`), nama pembuat bank soal, dan (opsional pada tooltip/subtext) daftar guru pengampu per rombel hasil pemetaan `teacher_assignments`.

  * Dapat memfilter lebih lanjut berdasarkan **Mata Pelajaran** dan **Rombel** secara bebas.

### 2.4 Isolasi Data per Rombel (*Row-Level Scoping*) pada Aksi Lanjutan

| Aksi / Endpoint | Perilaku untuk Guru (Shared Bank) | Perilaku untuk Admin / Panitia | 
| ----- | ----- | ----- | 
| **`show()`** (`GET /{recap}`) | Hanya menampilkan `CbtRecapScore` milik siswa pada rombel yang diampu guru untuk `recap.subject_id`; statistik rata-rata/min/maks/KKTP dihitung dari rombel tersebut saja. | Menampilkan semua rombel + dropdown filter per rombel. | 
| **`export()`** (`GET /{recap}/export`) | Hanya mengekspor baris siswa dari rombel ampuannya. Jika query `?rombel=...` mengarah ke rombel yang bukan ampuannya -> **tolak `403 Forbidden`**. | Bebas ekspor semua rombel atau 1 rombel tertentu. | 
| **`katrol()`** (`POST /{recap}/katrol`) | **Hanya mengkatrol baris `CbtRecapScore` milik siswa pada rombel ampuannya** (`4C`) — **dilarang** mengubah nilai siswa milik guru lain (`4A, 4B`) dalam `CbtRecap` yang sama! | Dapat mengkatrol seluruh peserta atau memilih rombel spesifik. | 
| **`destroy()`** (`DELETE /{recap}`) | **Ditolak (`403`)** jika rekap berisi siswa dari rombel yang diampu guru lain (mencegah Guru A menghapus arsip nilai `4C` milik Guru B). | Diizinkan (selama belum dikunci). | 
| **Matriks Kesiapan (`readinessRows`)** | Hanya menampilkan jadwal CBT yang mapel & rombelnya masuk cakupan penugasan guru tersebut. | Menampilkan seluruh jadwal pada periode terpilih. | 

## 3. Instruksi Pra-Eksekusi untuk AI Agent

Sebelum menulis kode, AI Agent **wajib** memeriksa berkas-berkas berikut untuk memastikan nama kolom & relasi 100% akurat:

1. `app/Models/Cbt/CbtRecapScore.php` & migrasi tabel `cbt_recap_scores` — periksa apakah rombel siswa disimpan lewat `school_class_id`, `class_name`/`rombel`, atau melalui relasi `student->school_class_id`.

2. `app/Http/Controllers/Cbt/Concerns/ResolvesCbtScheduleScope.php` (trait yang dipakai `RekapController`) — periksa bagaimana `accessibleSchedulesQuery()` saat ini menangani guru dan pastikan selaras dengan logika shared bank.

3. `app/Services/Cbt/RecapService.php` & `app/Services/Cbt/ExcelExportService.php` — periksa signature `buildReadinessMatrix()`, `katrol()`, dan `exportRecap()` agar mendukung parameter `$allowedClassIds` (atau `$allowedClassNames`) secara bersih tanpa memutus pemanggil lain.

## 4. Rencana Implementasi Bertahap (Laravel Best Practices)

### Fase 1: Sentralisasi Logika Scoping (`CbtRekapScopeService`) & Policy (`CbtRecapPolicy`)

#### \[NEW\] `app/Services/Cbt/CbtRekapScopeService.php`

Pisahkan logika bisnis otorisasi & scoping data dari Controller agar DRY dan mudah diuji:

* `hasFullAccess(User $user): bool` — mengembalikan `true` untuk `isAdmin() || isPanitiaUjian() || isKepala()`.

* `getAllowedSubjectIds(User $user): ?Collection` — mengembalikan `null` jika full access atau mode bebas; mengembalikan daftar `subject_id` unik dari `teacher_assignments` jika mode Dibatasi Khusus.

* `getAllowedClassIdsForSubject(User $user, int $subjectId): ?Collection` — mengembalikan `null` jika full access; untuk Guru mode Dibatasi Khusus mengembalikan `school_class_id` dari `teacher_assignments` untuk `(teacher_id, subject_id)`; untuk mode Bebas mengembalikan `$teacher->getAccessibleClassIds()`.

* `getFilterableSubjects(User $user, ?int $periodeId = null): Collection` — membangun daftar `Subject` untuk dropdown filter di UI (urut abjad nama mapel).

* `getFilterableClasses(User $user, ?int $subjectId = null): Collection` — membangun daftar `SchoolClass` untuk dropdown filter rombel (otomatis ter-scope untuk Guru).

* `scopeRecapsQuery(Builder $query, User $user): Builder`:

  * Untuk full access: tidak membatasi kepemilikan.

  * Untuk Guru mode Dibatasi Khusus: ambil pasangan `(subject_id => [school_class_ids])` dari `teacher_assignments` guru dalam **1 query**, lalu terapkan `where(function ($q) use ($assignmentsBySubject) { ... })` di mana tiap pasangan mengecek `subject_id = $subjectId` **AND** `whereHas('scores', ...)` pada `school_class_ids` tersebut (menghindari N+1 dan menjamin akurasi shared bank).

  * Untuk Guru mode Bebas: cocokkan `teacher_id = $teacher->id` **OR** `whereHas('scores', ...)` pada `$teacher->getAccessibleClassIds()`.

* `scopeRecapScoresQuery(Builder $query, User $user, CbtRecap $recap): Builder` — membatasi query `CbtRecapScore` hanya ke `getAllowedClassIdsForSubject($user, $recap->subject_id)`.

* `canDeleteRecap(User $user, CbtRecap $recap): bool` — `true` untuk Admin/Panitia; untuk Guru hanya `true` jika ia pembuat bank soal **dan** tidak ada `CbtRecapScore` dari rombel di luar wewenangnya.

#### \[NEW\] `app/Policies/CbtRecapPolicy.php` (daftarkan di `AppServiceProvider`)

* `viewAny(User $user): bool`

* `view(User $user, CbtRecap $recap): bool` — delegasi ke `CbtRekapScopeService` (memastikan ada akses mapel + irisan rombel).

* `export(User $user, CbtRecap $recap): bool` — sama dengan `view()`.

* `katrol(User $user, CbtRecap $recap): bool` — menolak Kepala (`! $user->isKepala()`), lalu cek `view()`.

* `delete(User $user, CbtRecap $recap): bool` — menolak Kepala, lalu delegasi ke `canDeleteRecap()`.

### Fase 2: Validasi Request & Pembaruan `RekapController` + Services

#### \[NEW\] `app/Http/Requests/Cbt/FilterRekapRequest.php`

* Memvalidasi parameter query GET:

  * `periode_id`: `nullable|integer|exists:ujian_periode,id`

  * `subject_id`: `nullable|integer|exists:subjects,id`

  * `school_class_id`: `nullable|integer|exists:school_classes,id`

* Memastikan nilai filter bersih sebelum masuk ke controller.

#### \[MODIFY\] [`RekapController.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/app/Http/Controllers/Cbt/RekapController.php)

* **`index(FilterRekapRequest $request, RecapService $recapService, CbtRekapScopeService $scopeService)`:**

  * Gantikan filter `where('teacher_id', ...)` dengan `$scopeService->scopeRecapsQuery($recapsQuery, $user)`.

  * Terapkan filter opsional `subject_id` (jika Guru mengirim `subject_id` di luar `getAllowedSubjectIds()`, kembalikan koleksi kosong atau abaikan secara aman—jangan pernah bocorkan mapel lain).

  * Terapkan filter opsional `school_class_id` (melalui `whereHas('scores', ...)` pada kelas terpilih).

  * Gunakan `withCount` ter-scope (`visible_scores_count`) dan peta rombel yang boleh dilihat per rekap agar tidak terjadi N+1 query di Blade.

  * Filter juga `$readinessRows` sesuai mapel/rombel yang diampu Guru.

  * Kirim `$subjects`, `$classes`, `$selectedSubjectId`, dan `$selectedClassId` ke view.

* **`show()`, `export()`, `katrol()`, `destroy()`:**

  * Terapkan `$this->authorize(...)` menggunakan `CbtRecapPolicy`.

  * Oper `$allowedClassIds = $scopeService->getAllowedClassIdsForSubject($user, $recap->subject_id)` ke query skor di `show()`, ke `ExcelExportService::exportRecap()`, dan ke `RecapService::katrol()`.

  * Pada `export()`, jika parameter `rombel` dikirim oleh Guru untuk rombel di luar `$allowedClassIds`, langsung `abort(403)`.

* **`leger()` & `exportLeger()`:**

  * Pastikan dropdown `subject_id` dan `school_class_id` pada Leger juga menggunakan `$scopeService` agar konsisten dengan `/cbt/manage/rekap`.

#### \[MODIFY\] `RecapService.php` & `ExcelExportService.php`

* Perbarui `katrol()` agar menerima `?Collection $allowedClassIds = null` dan hanya memperbarui `CbtRecapScore` yang berada dalam `$allowedClassIds` bila tidak `null`.

* Perbarui `exportRecap()` agar menerima `?Collection $allowedClassIds = null` dan hanya mengekspor siswa dalam `$allowedClassIds` (serta menyelaraskan filter `rombel` opsional di dalam batas tersebut).

### Fase 3: Pembaruan UI Filter & Tampilan Shared Bank (`resources/views/cbt/rekap/`)

#### \[MODIFY\] [`resources/views/cbt/rekap/index.blade.php`](https://github.com/giehotz/absensi-laravel/blob/feat/cbt-module/resources/views/cbt/rekap/index.blade.php)

* Tambahkan bar filter GET bergaya Neo-Brutalism pada bagian daftar arsip rekap dengan:

  1. Dropdown **Mata Pelajaran** (`name="subject_id"` — opsi `"Semua Mapel"` + daftar `$subjects` yang sudah di-scope untuk guru).

  2. Dropdown **Rombel / Kelas** (`name="school_class_id"` — opsi `"Semua Rombel"` + daftar `$classes` yang sudah di-scope).

  3. Pertahankan parameter `periode_id` (`<input type="hidden" name="periode_id" value="{{ $selectedPeriodeId }}">`) agar filter periode dan filter mapel tidak saling menghapus, plus tombol **"Reset Filter"** bila ada filter aktif.

* Pada setiap baris tabel rekap:

  * Tampilkan badge **Rombel Cakupan** (untuk Guru hanya rombel yang ia ampu pada mapel tersebut) dan jumlah siswa sesuai `visible_scores_count`.

  * Tampilkan badge **`Bank Bersama`** disertai nama pembuat bank soal apabila `recap->teacher_id !== auth()->user()->teacher?->id`.

  * Sembunyikan tombol `Hapus` jika `@cannot('delete', $recap)`.

## 5. Rencana Pengujian Otomatis (PHPUnit Feature Tests)

Buat `tests/Feature/Cbt/RekapSubjectScopeTest.php` yang memverifikasi seluruh skenario berikut:

| No | Skenario Pengujian | Hasil yang Diharapkan | 
| ----- | ----- | ----- | 
| 1 | **Shared Bank Lintas Guru:** Guru A (Matematika `4A, 4B`, pembuat bank) & Guru B (Matematika `4C`, bukan pembuat bank) membuka `/cbt/manage/rekap` | Keduanya melihat Rekap Matematika Kelas 4; dropdown filter Mapel keduanya hanya berisi `Matematika` (bukan mapel guru lain); jumlah siswa pada baris Guru A hanya hitung `4A+4B` dan Guru B hanya hitung `4C`. | 
| 2 | **Isolasi Mapel & Tingkat:** Guru C (B. Indonesia `4A–4C`) & Guru D (Matematika `5A`) membuka `/cbt/manage/rekap` | Keduanya **tidak melihat** Rekap Matematika Kelas 4; memaksa query `?subject_id=Matematika` oleh Guru C tidak menampilkan data Matematika. | 
| 3 | **Row-Level Scoping pada `show()` & Anti-IDOR `export()`:** Guru B membuka detail & ekspor Excel Rekap Matematika Kelas 4 | `show()` hanya menampilkan siswa `4C`; `export()` hanya memuat siswa `4C`; akses `export?rombel=4A` oleh Guru B ditolak **`403 Forbidden`**. | 
| 4 | **Isolasi `katrol()` pada Shared Recap:** Guru B menjalankan `POST /{recap}/katrol` | Hanya `CbtRecapScore` siswa `4C` yang berubah; nilai siswa `4A` & `4B` milik Guru A tetap utuh tidak tersentuh. | 
| 5 | **Proteksi `destroy()` pada Shared Recap:** Guru A mencoba menghapus `CbtRecap` yang berisi nilai `4C` milik Guru B | Ditolak **`403 Forbidden`**; Admin & Panitia tetap dapat menghapus. | 
| 6 | **Akses Admin, Panitia, Kepala, & Guru Mode Bebas:** | Admin/Panitia/Kepala melihat semua mapel & rombel (Kepala `403` untuk mutasi); Guru tanpa `teacher_assignments` mengikuti aturan mode Bebas/Fleksibel. | 

**Verifikasi Akhir (`AGENTS.md`):**

* Jalankan `vendor/bin/pint --dirty`

* Jalankan `php artisan test --compact tests/Feature/Cbt/RekapSubjectScopeTest.php tests/Feature/Cbt`