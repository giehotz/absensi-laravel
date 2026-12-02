# Blueprint 07 — Penyatuan Jadwal Ujian & Aturan Metode Otomatis (Tertulis vs CBT)

> **Status:** Terimplementasi & Terverifikasi  
> **Target Workspace:** `d:\absensi-laravel` (branch `feat/cbt-module`)  
> **Tujuan:** Menyatukan `/ujian/jadwal-ujian` dan `/cbt/manage/jadwal` menjadi **1 fitur jadwal utuh**. Panitia cukup mengatur metode ujian per tingkat/kelas (mis. Kelas 1–3 Tertulis, Kelas 4–6 CBT), lalu saat jadwal disusun di `/ujian/jadwal-ujian`, metode ujian otomatis terpilih dan jadwal CBT langsung mewarisi waktu/tanggalnya.

---

## 1. Prinsip Arsitektur (Single Source of Truth)

1. **Satu Sumber Jadwal (`ujian_jadwal`):** Seluruh jadwal reguler (tanggal, jam mulai/selesai, durasi, mapel, tingkat/kelas, dan `jam_ke`) disusun sekali di **`/ujian/jadwal-ujian`**.
2. **Pewarisan Otomatis ke CBT (`cbt_schedules`):** Jadwal di `ujian_jadwal` dengan `metode_ujian = 'cbt'` otomatis tampil pada Tab **Konfigurasi CBT** sehingga Panitia cukup menautkan **Bank Soal (`cbt_question_bank_id`)** dan opsi teknis CBT.
3. **Sinkronisasi 1 Arah (`ujian_jadwal` → `cbt_schedules`):** Perubahan tanggal, jam, durasi, sesi, maupun perpindahan `metode_ujian` (`cbt` → `tertulis` menonaktifkan `is_active = false`) otomatis tersinkron ke `cbt_schedules` yang tertaut (`ujian_jadwal_id`).
4. **Jadwal Susulan Tetap Didukung:** Opsi membuat jadwal CBT mandiri (tanpa `ujian_jadwal_id`) tetap tersedia di `/cbt/manage/jadwal/create`.

---

## 2. Perubahan Skema Database

- **`ujian_periode.metode_ujian_rules`** (`json->nullable()`): Menyimpan aturan `{ "by_level": { "1": "tertulis", ... }, "by_class": {} }`.
- **`ujian_jadwal.metode_ujian`** (`string(20)->default('tertulis')`, berindeks `idx_ujian_jadwal_periode_metode`): Nilai `'tertulis'` atau `'cbt'`.

---

## 3. Komponen Utama

- **Model & Service:** `UjianPeriode::resolveMetodeFor()`, `UjianJadwal::booted()` (`creating` & `updated`), `App\Services\Ujian\UjianJadwalSyncService`.
- **Controller & Route:** `PUT /ujian/periode/{periode}/metode-rules` (`JenisUjianController@updateMetodeRules`), pembaruan `JadwalUjianController` (`index`, `store` dengan split `$isMixed`, `update`).
- **UI & Sidebar:** Panel aturan metode per tingkat (1–6), 2 Tab (`Jadwal Ujian Master` & `Konfigurasi CBT`), filter metode (`Semua | Tertulis | CBT`), serta menu sidebar terpadu `📅 Jadwal Ujian & CBT` di `layouts/ujian.blade.php`.
- **Automated Test:** `tests/Feature/Ujian/UnifiedScheduleMethodTest.php`.
