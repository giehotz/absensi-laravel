# Blueprint 06 — Penyatuan Modul Manajemen Ujian SAS & CBT (Unified Exam Portal)

> **Status:** Rancangan Integrasi UI, Alur Kerja, & Data  
> **Target Workspace:** `d:\absensi-laravel` (branch `feat/cbt-module`)  
> **Pedoman:** Hasil analisa MCP `craft-anything` (`01-database-and-auth.md` s.d. `05-verification-and-testing.md`)  
> **Tujuan:** Menggabungkan **📝 Manajemen Ujian SAS** (`ujian_*`, `routes/ujian.php`) dan **🧪 CBT** (`cbt_*`, `routes/cbt.php`) menjadi **satu modul utuh Manajemen Ujian Siswa** dengan portal & sidebar terpisah dari `/admin/dashboard`.

---

## 1. Konsep Arsitektur & Pemisahan dari `/admin/dashboard`

1. **Satu Pintu Masuk dari Dashboard Utama (`/admin/dashboard` & `/guru/dashboard`):**
   - Hapus menu terpisah `📝 Manajemen Ujian SAS` dan `🧪 Bank Soal CBT (Uji Coba)` dari sidebar utama `/admin/dashboard`.
   - Ganti menjadi **1 tombol/menu pintas** di sidebar utama: **`🎓 Portal Manajemen Ujian`** yang mengarah ke beranda terpadu (`/ujian` atau `/ujian/dashboard`) menggunakan layout khusus **`resources/views/layouts/ujian.blade.php`** (Tailwind CSS v4 Neobrutalism).
   - Di dalam `layouts/ujian.blade.php`, sediakan tombol **"← Kembali ke Dashboard Utama"** di bagian atas/bawah sidebar agar Admin/Guru/Panitia dapat berpindah konteks dengan cepat.
2. **Isolasi Kode Tetap Terjaga (Modular Monolith):**
   - Backend tetap terpisah rapi (`App\Http\Controllers\Ujian\*` untuk administrasi fisik/SAS dan `App\Http\Controllers\Cbt\*` untuk mesin CBT online) agar tidak merusak test eksisting.
   - Penyatuan dilakukan di **layer UI (layout `ujian.blade.php`), navigasi sidebar, dan relasi alur kerja** (`ujian_periode` ↔ `ujian_jadwal` ↔ `cbt_schedules`).

---

## 2. Struktur Menu Sidebar Terpadu (`layouts/ujian.blade.php`)

Menu disusun secara kronologis mengikuti siklus pelaksanaan ujian (dari persiapan hingga arsip nilai):

| Grup Menu | Item Menu | Sumber Modul | Hak Akses |
|---|---|---|---|
| **Ringkasan** | Beranda Portal Ujian (Statistik Periode Aktif, Peserta, Bank Soal Siap, Ujian Berlangsung, & Token Aktif) | Gabungan `ujian` + `cbt` | Admin, Panitia, Guru, Kepala (RO) |
| **1. Persiapan & Master** | Jenis Ujian & Periode (`ujian_jenis`, `ujian_periode`) | `ujian.*` | Admin, Panitia |
| | Panitia Ujian (`ujian_panitia`) | `ujian.*` | Admin |
| | Ruang & Sesi Ujian (`ujian_ruang`, `ujian_sesi`) | `ujian.*` | Admin, Panitia |
| | Peserta, Nomor Peserta & Kartu (`ujian_peserta`) | `ujian.*` | Admin, Panitia |
| **2. Bank Soal (CBT)** | Bank Soal & 5 Tipe Soal (`cbt_question_banks`, `cbt_questions`) | `cbt.manage.bank-soal.*` | Admin, Panitia, Guru (Policy) |
| | Import Soal Excel / Word AKM | `cbt.manage.bank-soal.*` | Admin, Panitia, Guru (Policy) |
| **3. Penjadwalan** | Jadwal Ujian & Pengawas (`ujian_jadwal`, `ujian_jadwal_pengawas`) | `ujian.*` | Admin, Panitia |
| | Aktivasi & Pengaturan Jadwal CBT (`cbt_schedules`) | `cbt.manage.jadwal.*` | Admin, Panitia |
| **4. Pelaksanaan** | Token Ujian (`cbt_tokens` — Manual & Auto-Refresh) | `cbt.manage.token.*` | Admin, Panitia |
| | Monitoring Status & Reset Peserta (`cbt_student_durations`, `cbt_exam_logs`) | `cbt.manage.monitoring.*` | Admin, Panitia, Pengawas, Guru |
| | Unlock Akun Terkunci (`RateLimiter` 3x/600s) | `cbt.users.unlock` | Admin, Panitia |
| **5. Penilaian & Arsip** | Koreksi Jawaban & Nilai (`cbt_student_scores`, Katrol) | `cbt.manage.nilai.*` | Admin, Panitia, Guru |
| | Analisis Butir Soal (Pearson $r$, $P$, $D$) | `cbt.manage.analisis.*` | Admin, Panitia, Guru |
| | Rekap Nilai & Export Excel (`cbt_recaps`) | `cbt.manage.rekap.*` | Admin, Panitia, Guru |
| **6. Administrasi & Cetak** | Pengaturan TTD & Kop (`ujian_pengaturan_ttd`) | `ujian.*` | Admin, Panitia |
| | Cetak Kartu, Daftar Hadir, Berita Acara (Offline & CBT) | Gabungan `ujian.*` + `cbt.manage.cetak.*` | Admin, Panitia |

---

## 3. Titik Keterkaitan Data (End-to-End Integration Flow)

Agar kedua modul tidak berjalan sendiri-sendiri, alur datanya diikat pada **4 titik penghubung**:

### A. Periode Aktif sebagai Konteks Global (`ujian_periode`)
- Header Portal Ujian menampilkan **Periode Ujian Aktif** (mis. *SAS Ganjil 2026/2027*).
- Seluruh halaman di dalam portal (Peserta, Jadwal, Jadwal CBT, Token, Monitoring, dan Rekap) otomatis memfilter data berdasarkan `ujian_periode_id` aktif tersebut.

### B. Penautan 1-Klik: `ujian_jadwal` ↔ `cbt_schedules`
- Di halaman **Jadwal Ujian (`ujian_jadwal`)**, tambahkan kolom status **`Mode CBT`**:
  - Jika jadwal belum ditautkan ke `cbt_schedules`, tampilkan tombol **"Aktifkan CBT"** yang langsung membuka form/modal pembuatan `cbt_schedules` dengan `ujian_periode_id`, `ujian_jadwal_id`, `ujian_jenis_id`, `start_date`, dan `end_date` **terisi otomatis** (Panitia tinggal memilih `cbt_question_bank_id` yang sesuai mapel/tingkat, lalu atur token & acak soal).
  - Jika sudah tertaut, tampilkan badge **`CBT Aktif`** + pintasan langsung ke **Monitoring Status** dan **Nilai/Koreksi**.
- Jadwal CBT susulan/remedial tetap bisa dibuat mandiri di menu Jadwal CBT karena `cbt_schedules` menggunakan `index` biasa (non-unique).

### C. Sinkronisasi Peserta, Ruang, Sesi, & Pengawas
- **Siswa (`ujian_peserta`):** Saat siswa membuka `/cbt/siswa`, identitas nomor peserta, ruang (`ujian_ruang`), dan jam sesi (`ujian_sesi`) otomatis diambil dari `ujian_peserta` pada `ujian_periode_id` terkait.
- **Pengawas (`ujian_jadwal_pengawas`):** Guru yang terjadwal sebagai `pengawas_1_id` atau `pengawas_2_id` pada ruang tertentu di `ujian_jadwal_pengawas` otomatis mendapat akses ke **Monitoring Status & Reset Login/Timer** khusus untuk siswa di ruang yang dia awasi.

### D. Penyatuan Cetak Administrasi (`<x-print-preview-layout>`)
- **Kartu Peserta (`ujian.kartu.print`):** Tambahkan opsi tampilan info login CBT (Username/NISN) di kartu peserta yang sudah ada tanpa membuat template kartu baru.
- **Berita Acara Ujian (`ujian_berita_acara` + `cbt_student_durations`):** Saat mencetak Berita Acara untuk jadwal yang berstatus CBT Aktif, jumlah peserta hadir/selesai dan catatan pelanggaran (`cbt_exam_logs.violation_reason`) dapat ditarik otomatis sebagai data awal.

---

## 4. Rencana Eksekusi Teknis (Bertahap & Non-Regresi)

1. **Tahap 1 — Penyatuan Layout & Navigasi:**
   - Perbarui `resources/views/layouts/ujian.blade.php` dengan 6 grup menu terpadu di atas (termasuk kondisi `@if` sesuai role: Admin, Panitia, Guru, Kepala).
   - Arahkan seluruh view `resources/views/cbt/manage/*` agar mewarisi `layouts/ujian.blade.php` (seragam dengan modul SAS).
   - Ringkas menu di `resources/views/layouts/admin.blade.php` dan `guru.blade.php` menjadi 1 pintu masuk **`🎓 Portal Manajemen Ujian`**.
2. **Tahap 2 — Integrasi Beranda Portal & Tautan Jadwal:**
   - Perbarui Dashboard Portal Ujian (`/ujian`) agar menampilkan ringkasan gabungan (status periode SAS + statistik bank soal, jadwal CBT aktif, dan widget Token aktif).
   - Tambahkan kolom/aksi **"Aktifkan CBT"** pada daftar `ujian_jadwal` yang mem-prefill form `cbt_schedules` (`ujian_jadwal_id` & `ujian_periode_id`).
3. **Tahap 3 — Integrasi Akses Pengawas & Cetak:**
   - Hubungkan filter ruang pada `MonitoringStatusController` agar pengawas dari `ujian_jadwal_pengawas` otomatis melihat daftar siswa di ruang tugasnya.
   - Sinkronkan menu cetak CBT (`cbt.manage.cetak.*`) ke tab/grup Administrasi & Cetak yang sama dengan `ujian.administrasi.*`.
4. **Tahap 4 — Verifikasi & Test:**
   - Pastikan seluruh 26 test modul CBT tetap hijau (`php artisan test --compact tests/Feature/Cbt`) dan tidak ada route `ujian.*` eksisting yang patah.
   - Uji navigasi peran: Admin, Panitia Ujian, Guru Mapel, Pengawas Ruang, dan Kepala (tetap read-only).