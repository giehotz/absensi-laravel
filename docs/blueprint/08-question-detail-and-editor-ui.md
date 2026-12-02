# Blueprint 08 — Detail Soal & Full-Page Editor Tambah/Edit Soal (Adaptasi GarudaCBT → Neo-Brutalism)

> **Status:** Dokumen Rancangan UI & Implementation Plan  
> **Target Workspace:** `d:\absensi-laravel` (branch `feat/cbt-module`)  
> **Referensi Legacy (Read-Only):** `D:\garuda\application\views\cbt\banksoal\detail.php` & `soal.php`  
> **Prinsip Utama:** Menghilangkan modal/popup (`#questionModal`) pada `bank-soal/show.blade.php`, menggantinya dengan **halaman penuh tersendiri (Full-Page Editor)** yang mengadaptasi ergonomi `buatsoal` GarudaCBT ke dalam sistem desain **Neo-Brutalism Portal Ujian** (`layouts/ujian.blade.php`).

---

## 1. Context & Goals

### Masalah Saat Ini
Di `resources/views/cbt/bank-soal/show.blade.php`, tombol **Tambah Soal** dan **Edit** membuka modal dialog (`#questionModal`) berukuran terbatas (`max-w-4xl`). Untuk soal panjang, tabel menjodohkan, rumus KaTeX, serta gambar, modal terasa sempit, sulit di-scroll, dan tidak memiliki navigasi cepat antar-nomor soal seperti `soal.php` di GarudaCBT.

### Tujuan
1. Menyediakan **Halaman Detail Soal** (`/cbt/manage/bank-soal/{bank}`) yang ringkas, informatif, dan cepat dipindai (identitas bank, progres kuota 5 tipe soal, toolbar aksi, filter tab tipe soal, dan kartu butir soal).
2. Menyediakan **Full-Page Editor Tambah/Edit Soal** (`/cbt/manage/bank-soal/{bank}/soal/create` dan `/cbt/manage/bank-soal/{bank}/soal/{question}/edit`) dengan **Tab 5 Tipe Soal**, **Strip Navigasi Nomor Soal (`1..N` + `+ Tambah Nomor`)**, editor lega dengan **KaTeX** & **upload/paste gambar (`QuestionMediaService`)**, serta aksi **Simpan** dan **Simpan & Tambah Berikutnya**.
3. Mempertahankan 100% kontrak JSON 5 tipe soal (`options`, `answer_key`, `attachments`), `CbtQuestionBankPolicy`, `EnsureKepalaMonitoring` (read-only), dan seluruh test `CbtBankSoalModuleTest.php`.

---

## 2. Design Tokens & Foundations

### Tipografi
- `font.family.primary`: `Poppins` (stack: `Poppins, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif`)
- `font.size.xs`: `12px` | `font.size.sm` / `base`: `14px` (`line-height: 21px`) | `font.size.md`: `16px` | `font.size.lg`: `20px` | `font.size.xl`: `24px`

### Semantic Color Tokens (WCAG 2.2 AA Contrast Safe)
| Token | Nilai | Penggunaan |
|---|---|---|
| `color.surface.canvas` | `#f8f9fa` | Latar halaman Portal Ujian |
| `color.surface.raised` | `#ffffff` | Kartu butir soal & panel editor |
| `color.surface.muted` | `#f1f5f9` | Header tabel, toolbar sekunder, kotak pratinjau |
| `color.text.primary` | `#1f2d3d` | Teks utama & konten soal (kontras ≥ 12:1 di atas `#ffffff`) |
| `color.text.secondary` | `#444444` | Metadata, label input, keterangan helper (kontras ≥ 9:1) |
| `color.text.inverse` | `#ffffff` | Teks di atas tombol/badge gelap (`#0f172a`) atau aksen kuat |
| `color.border.strong` | `#111111` | Border Neo-Brutalism utama `2px solid` |
| `color.border.muted` | `#cbd5e1` | Pemisah internal ringan di dalam kartu soal |
| `color.accent.primary` | `#5294ff` | Aksi utama / Pilihan Ganda |
| `color.accent.warning` | `#ffd43b` | PG Kompleks / status belum lengkap (**wajib** teks `color.text.primary`) |
| `color.accent.success` | `#20c997` | Soal tersimpan / kunci benar / Isian Singkat |
| `color.accent.danger` | `#ff6b6b` | Hapus / error validasi / Menjodohkan |

### Spacing, Radius, Shadow, & Motion
- **Spacing:** Grid 4px/8px (`4px`, `8px`, `12px`, `16px`, `20px`, `24px`)
- **Radius:** `4px` (badge/pil), `6px` (input/tombol), `8px` (kartu/section)
- **Shadow:** `shadow.neo.sm = 2px 2px 0px #111111`, `shadow.neo.md = 4px 4px 0px #111111`
- **Motion:** `150ms` (hover/active tombol), `300ms` (transisi sidebar/panel)

---

## 3. Arsitektur & Rencana Perubahan Kode

### A. Routes (`routes/cbt.php`)
Tambahkan 2 rute GET penuh di dalam grup `cbt.manage.` (di atas `Route::resource('bank-soal', ...)`):
- `GET bank-soal/{bank}/soal/create` → `QuestionController@create` (`cbt.manage.bank-soal.questions.create`)
- `GET bank-soal/{bank}/soal/{question}/edit` → `QuestionController@edit` (`cbt.manage.bank-soal.questions.edit`)

Rute mutasi eksisting (`store`, `update`, `destroy`) tetap dipertahankan agar kompatibel dengan seluruh test.

### B. Controller (`app/Http/Controllers/Cbt/QuestionController.php`)
1. **`create(Request $request, CbtQuestionBank $bank): View`:**
   - `Gate::authorize('update', $bank);`
   - Baca `?type=` (`1..5`, default `1`).
   - Ambil daftar nomor soal yang sudah ada untuk tipe tersebut (`existingQuestions`) dan hitung `nextNumber = max + 1`.
   - Render `resources/views/cbt/bank-soal/questions/editor.blade.php` dengan `$question = null`, `$activeType`, `$existingQuestions`, `$nextNumber`.
2. **`edit(CbtQuestionBank $bank, CbtQuestion $question): View`:**
   - `Gate::authorize('update', $bank);`
   - `abort_unless((int) $question->cbt_question_bank_id === (int) $bank->id, 404);`
   - Ambil `$existingQuestions` untuk `$question->question_type` dan render `editor.blade.php` dengan `$question`.
3. **`store()` & `update()`:**
   - Cek `$request->input('save_action')`:
     - Jika `'save_and_next'`: redirect ke `route('cbt.manage.bank-soal.questions.create', [$bank, 'type' => $question->question_type])` dengan flash `success`.
     - Default (`'save'`): redirect ke `route('cbt.manage.bank-soal.show', [$bank, 'type' => $question->question_type])`.

### C. Halaman Detail Soal (`resources/views/cbt/bank-soal/show.blade.php`)
- **Hapus seluruh markup `#questionModal`** dan script modal-nya.
- **Header & Toolbar Aksi:**
  - Identitas bank soal (`bank_code`, mapel, jenis ujian, guru, tahun ajaran, status `Draft` vs `Siap Ujian`).
  - Tombol aksi: `+ Tambah Soal` (`<a href="{{ route('cbt.manage.bank-soal.questions.create', $bank) }}">`), `Import Excel/Word`, `Template Excel`, `Edit Pengaturan`, dan `Publikasikan` (disembunyikan otomatis untuk `kepala` via `$canManage`).
- **Ringkasan Kuota & Kelengkapan 5 Tipe (Adaptasi `detail.php`):**
  - Kartu status per tipe: menampilkan `Tampil / Kuota` dan `Bobot %` dengan indikator hijau (terpenuhi) vs kuning/merah (kurang).
- **Tab Filter 5 Tipe + Daftar Kartu Soal:**
  - Filter instan (`Semua`, `1. PG`, `2. PG Kompleks`, `3. Menjodohkan`, `4. Isian`, `5. Esai`).
  - Setiap kartu soal menampilkan: Nomor & Tipe, status `Tampil`/`Sembunyi`, konten HTML (`cbt-prose` + KaTeX), opsi & kunci jawaban yang ditandai jelas, lampiran, serta tombol **Edit** (`<a href="{{ route('cbt.manage.bank-soal.questions.edit', [$bank, $question]) }}">`) dan **Hapus** (konfirmasi).

### D. Full-Page Editor Tambah/Edit Soal (`resources/views/cbt/bank-soal/questions/editor.blade.php`)
Mengadaptasi ergonomi `D:\garuda\application\views\cbt\banksoal\soal.php`:
1. **Header Ringkas:** Judul *Tambah Soal* / *Edit Soal #N*, info Bank Soal (`bank_code`, mapel, kuota tampil tipe aktif), serta tombol `← Kembali ke Detail Soal`.
2. **Tab 5 Tipe Soal:** Navigasi tab (`1. Pilihan Ganda`, `2. PG Kompleks`, `3. Menjodohkan`, `4. Isian Singkat`, `5. Esai/Uraian`) yang berpindah ke `questions.create?type={t}`.
3. **Strip Navigasi Nomor Soal (Ergonomi `soal.php`):**
   - Pil nomor `1..N` dari `$existingQuestions` pada tipe aktif:
     - **Aktif:** latar `#ffd43b`, border `2px solid #111111`, shadow Neo.
     - **Tersimpan & Lengkap:** latar `#d3f9d8` (hijau).
     - **Draft / Belum Lengkap (mis. kunci kosong):** latar `#ffe3e3` (merah muda).
   - Tombol `+ Tambah Nomor Baru` menuju `questions.create?type={activeType}`.
4. **Area Editor Konten & Opsi (Lega, Full-Width):**
   - **Teks Soal:** Textarea/editor HTML dengan tombol bantu **Sisipkan Gambar** (file reader base64 → diproses `QuestionMediaService`) dan **Pratinjau KaTeX Live**.
   - **Panel Dinamis per Tipe:**
     - *Tipe 1 (PG):* Opsi `A..E` (sesuai `$bank->option_count`) + radio kunci jawaban benar.
     - *Tipe 2 (PG Kompleks):* Opsi `A..E` dinamis + checkbox multi-kunci.
     - *Tipe 3 (Menjodohkan):* Builder baris & kolom + matriks/pilihan pasangan kunci.
     - *Tipe 4 (Isian Singkat):* Jawaban eksak, daftar alternatif jawaban, & toggle *case-sensitive*.
     - *Tipe 5 (Esai):* Rubrik penilaian (opsional).
   - **Pengaturan Butir & Lampiran:** `difficulty` (1–10), toggle `is_displayed` (Tampilkan saat ujian), dan upload lampiran audio/dokumen (`attachments[]`).
5. **Action Bar Bawah (Sticky / Jelas):**
   - Tombol `Batal` (kembali ke `bank-soal.show`)
   - Tombol `Simpan Soal` (`save_action=save`)
   - Tombol `Simpan & Tambah Berikutnya` (`save_action=save_and_next`)

---

## 4. Component States, Interactions, & WCAG 2.2 AA

### Aturan State Wajib
Setiap kontrol interaktif (tombol, tab tipe soal, pil nomor soal, input, checkbox/radio, kartu opsi) **wajib** memiliki state eksplisit:
- `default`: border `#111111` `2px`, kontras teks ≥ 4.5:1.
- `hover`: pergeseran mikro `translate(1px, 1px)` atau highlight latar `#fff9db` (`150ms`).
- `focus-visible`: `outline: 3px solid #1d4ed8; outline-offset: 2px;` (tidak boleh disembunyikan).
- `active`: `translate(2px, 2px); box-shadow: none;`.
- `disabled`: `opacity: 0.55; cursor: not-allowed; box-shadow: none;`.
- `loading`: saat submit form, tombol menampilkan teks *"Menyimpan..."* dan `disabled` mencegah double-submit.
- `error`: border `#ff6b6b` + pesan error inline terhubung `aria-describedby`.

### Keyboard, Pointer, & Touch
- Seluruh tab tipe soal, pil nomor soal, dan tombol aksi dapat dioperasikan penuh via `Tab` / `Shift+Tab` / `Enter` / `Space`.
- *Touch target* minimum `44px × 44px` untuk tombol utama, tab, dan pil nomor soal.
- Konten panjang (HTML soal, gambar lebar, tabel) dibungkus `overflow-x-auto` dan `max-w-full` agar tidak menyebabkan *horizontal overflow* halaman.
- *Empty state* informatif pada Detail Soal maupun Strip Nomor Soal ketika belum ada butir soal.

---

## 5. Anti-Patterns (Dilarang)
- **Dilarang** memakai modal/popup untuk form Tambah atau Edit Soal.
- **Dilarang** menampilkan teks putih di atas `#ffd43b` (wajib `#1f2d3d` / `#111111`).
- **Dilarang** mengorbankan validasi backend (`StoreQuestionRequest` / `UpdateQuestionRequest`) atau membuka akses tulis untuk peran `kepala`.

---

## 6. QA & Verification Checklist (Untuk Tahap Implementasi Nanti)
- [ ] Navigasi `Tambah Soal` & `Edit` membuka halaman penuh (`/soal/create` & `/soal/{question}/edit`), bukan modal.
- [ ] Tab 5 Tipe Soal & Strip Nomor Soal (`1..N` + `+ Tambah Nomor`) berfungsi lancar.
- [ ] `Simpan Soal` kembali ke Detail Soal; `Simpan & Tambah Berikutnya` langsung membuka nomor berikutnya pada tipe yang sama.
- [ ] Gambar base64 terekstrak ke disk `public` via `QuestionMediaService` & rumus `$...$` ter-render oleh KaTeX lokal.
- [ ] Peran `kepala` tidak melihat tombol mutasi dan mendapat `403` jika mengakses `/soal/create` atau `/soal/{question}/edit`.
- [ ] Seluruh test `CbtBankSoalModuleTest.php` + test baru full-page editor lulus (`php artisan test --compact`) dan `npm run build` sukses.
