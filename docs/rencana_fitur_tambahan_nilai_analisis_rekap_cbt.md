# Perencanaan Fitur Tambahan: Nilai, Koreksi & Katrol, Analisis Butir Soal, dan Rekap Nilai & Excel

**Target Repositori:** [giehotz/absensi-laravel](https://www.google.com/search?q=https://github.com/giehotz/absensi-laravel) — Modul CBT (`feat/cbt-module`)
**Target Pengguna:** Admin / Panitia Ujian, Guru Mata Pelajaran / Wali Kelas, dan Kepala Madrasah (*read-only monitoring*)
**Konteks Operasional:** Madrasah Ibtidaiyah (MI) — Kurikulum Merdeka (KKTP), 1 Bank Soal bersama untuk seluruh rombel setingkat (mis. `4A`, `4B`, `4C`), dan kebutuhan dokumentasi Supervisi / PKKM serta pelaporan RDM (*Raport Digital Madrasah*).

---

## 1. Menu: Nilai, Koreksi & Katrol

Fokus menu ini adalah mempercepat koreksi guru, menjaga objektivitas penilaian esai/isian singkat, memastikan transparansi katrol nilai, dan menyediakan detail hasil per siswa yang dapat diaudit.

### 1.1 Lembar Jawab Detail per Siswa (*Student Answer Sheet Breakdown*)
* **Tampilan Detail per Butir Soal:** Klik nama siswa pada daftar nilai membuka halaman/drawer rincian seluruh soal yang dikerjakan: teks soal, jawaban siswa, kunci jawaban, bobot maksimal, skor yang diperoleh (termasuk rincian perhitungan penalti PG Kompleks & Menjodohkan), serta status (`Benar`, `Parsial`, `Salah`, `Kosong`).
* **Ringkasan Forensik Pengerjaan:** Menampilkan waktu mulai, waktu selesai, durasi efektif, jumlah reset sesi, dan jumlah log peringatan/keluar tab dari `cbt_exam_logs` secara ringkas di bagian atas lembar jawab.
* **Cetak Lembar Jawab PDF:** Tombol cetak lembar jawab siswa ber-kop surat (`<x-kop-surat :useBase64="true" />`) untuk arsip remediasi atau klarifikasi bersama orang tua.

### 1.2 Koreksi Cepat Esai & Isian Singkat (*Speed Grading*)
* **Mode Koreksi per Nomor Soal (*Question-by-Question Grading*):** Selain koreksi per siswa, guru dapat memilih 1 nomor soal esai/isian untuk melihat jawaban seluruh siswa secara vertikal dalam satu layar sehingga penilaian jauh lebih konsisten dan cepat.
* **Mode Anonim (*Blind Grading*):** Toggle untuk menyembunyikan nama dan kelas siswa selama proses koreksi esai agar penilaian bebas bias.
* **Pengelompokan Jawaban Isian Singkat (*Smart Grouping*):** Mengelompokkan jawaban isian singkat yang identik setelah normalisasi (*trim*, *case-insensitive*, hapus tanda baca) sehingga guru cukup klik **"Tandai Benar untuk Semua Jawaban Serupa"** satu kali untuk banyak siswa.
* **Preset Bobot Cepat & Catatan Korektor:** Tombol skor instan (`0%`, `25%`, `50%`, `75%`, `100%`) plus kolom catatan singkat per jawaban esai.
* **Indikator Progres Koreksi:** Badge progres (mis. `18/28 Esai Selesai`) dengan filter cepat **"Hanya Belum Dikoreksi"** serta peringatan otomatis apabila masih ada jawaban esai yang belum diberi skor saat hendak merekap nilai.

### 1.3 Simulasi Katrol Nilai (*Live Preview*) & Audit Trail
* **Pilihan Metode Katrol Terukur:**
  * **Skala Linear (*Min–Max Scaling*):** Memetakan rentang nilai lama ke batas minimal–maksimal baru tanpa mengubah urutan peringkat siswa.
  * **Penambahan Poin Tetap (`+N`):** Menambah skor merata dengan batas atas `100`.
  * **Akar Kuadrat / Kurva Halus ($10 \times \sqrt{\text{nilai}}$):** Membantu menaikkan nilai bawah lebih proporsional dibanding nilai atas.
  * **Pengangkatan Batas KKTP (*Flooring*):** Mengangkat siswa di rentang tertentu menuju batas ketuntasan minimal.
* **Pratinjau *Before vs After* Sebelum Simpan:** Tabel simulasi menampilkan perbandingan nilai asli, nilai setelah katrol, selisih (`+Δ`), perubahan rata-rata kelas, serta perubahan persentase ketuntasan KKTP sebelum tombol **"Terapkan Katrol"** dieksekusi.
* **Pemisahan Nilai Murni vs Nilai Katrol & *Undo*:** Nilai murni (`nilai_asli`) tidak pernah ditimpa; tersedia tombol **"Reset ke Nilai Asli"** dan catatan **Riwayat Katrol** (aktor, metode, parameter, waktu) yang dapat dipantau Admin dan Kepala Madrasah.

### 1.4 Penandaan Remedial & Susulan Otomatis
* Filter satu klik untuk menyaring siswa dengan kondisi **Belum Tuntas (`< KKTP`)** dan **Belum Mengerjakan**.
* Tombol **"Ekspor Daftar Remedial / Susulan"** untuk diserahkan kepada Panitia Ujian guna penjadwalan susulan di `/cbt/manage/jadwal`.

---

## 2. Menu: Analisis Butir Soal

Fokus menu ini adalah mengubah data pengerjaan CBT menjadi informasi pedagogis yang langsung bisa dipakai guru untuk memperbaiki kualitas soal serta menjadi bukti fisik siap cetak untuk Supervisi / PKKM.

### 2.1 Kartu Kesehatan Bank Soal (*Executive Summary*)
Menampilkan ringkasan kualitas perangkat soal secara menyeluruh di bagian atas halaman:
* **Rata-rata Tingkat Kesukaran ($P$)** dan **Rata-rata Daya Pembeda ($D$)**.
* **Indeks Reliabilitas Tes** (KR-20 untuk soal dikotomus PG atau Cronbach's Alpha untuk soal campuran berbobot) beserta interpretasinya (`Tinggi`, `Sedang`, `Rendah`).
* **Ringkasan Klasifikasi Soal:** Jumlah soal berkategori `Layak Simpan`, `Perlu Revisi`, dan `Dibuang / Bermasalah`.

### 2.2 Analisis Mendalam per Butir Soal (*Item-Level Detail*)
Setiap nomor soal dapat dibuka detailnya untuk menampilkan:
* **Indeks Kesukaran ($P$):** Klasifikasi `Mudah` ($> 0.70$), `Sedang` ($0.30\text{--}0.70$), dan `Sukar` ($< 0.30$).
* **Daya Pembeda ($D$):** Perbandingan proporsi benar antara **Kelompok Atas (27% teratas)** dan **Kelompok Bawah (27% terbawah)** dengan label (`Sangat Baik`, `Baik`, `Cukup`, `Jelek / Negatif`).
* **Analisis Efektivitas Pengecoh (*Distractor Analysis*):** Tabel/grafik batang distribusi persentase pemilih tiap opsi (`A`, `B`, `C`, `D`) untuk total peserta serta dipecah Kelompok Atas vs Kelompok Bawah.
* **Deteksi Anomali Otomatis:**
  * **Peringatan Dugaan Salah Kunci:** Muncul otomatis jika salah satu opsi pengecoh lebih banyak dipilih oleh **Kelompok Atas** dibandingkan kunci jawaban.
  * **Peringatan Pengecoh Mati:** Muncul otomatis jika ada opsi yang dipilih `< 5%` atau `0%` siswa.
* **Rekomendasi Aksi Otomatis per Soal:** Label status seperti `Pertahankan`, `Cek Kunci Jawaban`, `Revisi Pengecoh`, `Terlalu Mudah`, atau `Terlalu Sulit`.

### 2.3 Perbandingan Performa Antar Rombel Setingkat
Karena 1 Bank Soal pada jadwal CBT kini dipakai bersama oleh seluruh rombel pada tingkat yang sama (mis. `4A`, `4B`, `4C`):
* Tampilkan **Matriks Perbandingan Persentase Benar per Soal per Rombel**.
* Memudahkan guru dan kepala madrasah membedakan apakah tingkat kesalahan tinggi pada suatu nomor soal disebabkan oleh **kualitas soalnya** (rendah merata di semua rombel) atau **penguasaan materi di rombel tertentu** (hanya rendah di satu kelas).

### 2.4 Tindak Lanjut Langsung ke Bank Soal & *Re-grade* Aman
* **Tandai Soal Perlu Revisi (*Flagging*):** Guru dapat memberi tanda `Perlu Revisi` beserta catatan singkat langsung dari halaman analisis sehingga muncul sebagai pengingat saat Bank Soal dibuka pada periode berikutnya.
* **Koreksi Kunci & Hitung Ulang Massal (*Re-grade*):** Jika ditemukan soal PG yang salah kunci atau tidak valid, Admin/Panitia (atau Guru pemilik atas izin) dapat memperbaiki kunci atau menandai soal sebagai **Bonus (Semua Benar)**, lalu sistem otomatis menghitung ulang `cbt_student_scores` dengan pencatatan log audit.

### 2.5 Ekspor Laporan Analisis Butir Soal (PDF & Excel)
* **PDF Resmi Siap Supervisi / PKKM:** Ber-kop surat madrasah (`<x-kop-surat :useBase64="true" />`), berisi identitas ujian, statistik reliabilitas, tabel detail $P$, $D$, efektivitas pengecoh, rekomendasi tiap butir, serta blok tanda tangan Guru Mapel dan Kepala Madrasah.
* **Excel Analisis:** Menyertakan lembar statistik soal dan lembar matriks jawaban mentah (`1/0` atau skor per siswa per nomor).

---

## 3. Menu: Rekap Nilai & Excel

Fokus menu ini adalah menyatukan hasil seluruh jadwal ujian dalam satu periode menjadi dokumen nilai kolektif yang siap arsip, siap cetak, dan siap disalin ke **RDM (Raport Digital Madrasah)**.

### 3.1 Leger Nilai Terpadu per Rombel (Lintas Mata Pelajaran)
* **Tampilan Matriks Kelas:** Baris berisi daftar siswa urut abjad/NIS pada 1 rombel (mis. `4A`), kolom berisi seluruh mata pelajaran dalam `UjianPeriode` aktif, dilengkapi kolom otomatis **Jumlah**, **Rata-rata**, **Peringkat**, dan **Status Ketuntasan**.
* **Toggle Sumber Nilai:** Pengguna dapat beralih cepat antara tampilan **Nilai Murni**, **Nilai Akhir (Setelah Katrol)**, atau **Nilai Terbaik (jika ada Remedial)**.
* **Integrasi Nilai Ujian Tertulis / Praktik:** Menyediakan input cepat atau impor nilai ringkas untuk jadwal `metode_ujian = 'tertulis'` agar Leger Periode menampilkan seluruh mata pelajaran secara utuh (CBT + Non-CBT) dalam satu tempat.

### 3.2 Matriks Kesiapan & Penguncian Rekap (*Readiness & Lock*)
* **Dashboard Kesiapan Rekap (Admin & Panitia):** Matriks `Tingkat/Rombel × Mata Pelajaran` yang menampilkan status tiap jadwal secara jelas: `Belum Ujian`, `Esai Belum Dikoreksi`, `Siap Direkap`, atau `Terkunci (Final)`.
* **Validasi Sebelum Finalisasi (`is_recapped`):** Memblokir atau memberi peringatan keras jika masih ada siswa yang berstatus `Sedang Mengerjakan` atau ada soal esai yang belum dikoreksi.
* **Kunci & Buka Kunci Rekap:** Hanya Admin/Panitia yang dapat mengunci rekap final periode (mencegah perubahan nilai tak sengaja saat pengisian rapor), dengan pencatatan alasan jika dibuka kembali (*unlock*).

### 3.3 Ekspor Excel Multi-Sheet Profesional (`.xlsx`)
Setiap unduhan Excel disusun rapi dengan formula hidup (bukan sekadar angka mati) dan tata letak siap cetak:

| Nama Sheet | Isi Utama | Manfaat Utama |
| :--- | :--- | :--- |
| `1_Ringkasan` | Identitas periode, mapel/rombel, rata-rata, min, maks, standar deviasi, dan persentase ketuntasan KKTP (`COUNTIF`) | Bahan laporan cepat untuk Panitia & Kepala Madrasah |
| `2_Rekap_Nilai` | No, NIS, NISN, Nama, Rombel, Nilai Asli, Nilai Katrol, Nilai Akhir, Predikat/Status KKTP | Arsip nilai resmi guru & wali kelas |
| `3_Format_RDM` | Kolom ringkas (NISN, Nama, Nilai Akhir bulat `0–100`) sesuai urutan siswa | Memudahkan *copy-paste* langsung ke **RDM** |
| `4_Detail_Per_Soal` | Matriks skor per siswa untuk setiap nomor soal (`S1`..`Sn`) | Analisis lanjutan atau verifikasi manual |
| `5_Remedial_Susulan` | Daftar khusus siswa di bawah KKTP dan siswa yang belum mengikuti ujian | Daftar kerja tindak lanjut guru & panitia |

### 3.4 Cetak PDF Daftar Kumpulan Nilai (DKN) & Berita Acara
* **DKN per Rombel / per Mapel:** PDF ber-kop surat lengkap dengan statistik ketuntasan dan blok tanda tangan Wali Kelas / Guru Mapel / Kepala Madrasah.
* **Rekap Kehadiran & Berita Acara Digital:** Menggabungkan jumlah peserta terdaftar, hadir CBT, tidak hadir/susulan, dan catatan kejadian penting dari log ujian ke dalam satu lembar cetak resmi.

---

## 4. Matriks Hak Akses Fitur Tambahan (Admin/Panitia vs Guru vs Kepala)

| Fitur Tambahan | Admin / Panitia Ujian | Guru (Sesuai Penugasan & Bank Soal) | Kepala Madrasah (`EnsureKepalaMonitoring`) |
| :--- | :---: | :---: | :---: |
| Detail Lembar Jawab per Siswa & Cetak PDF | Semua jadwal | Hanya mapel/kelas ampuannya | Semua jadwal (Read-Only + Cetak) |
| Koreksi Esai per Soal, Mode Anonim, & Smart Grouping Isian | Semua jadwal | Hanya mapel/kelas ampuannya | Read-Only |
| Simulasi Katrol, Terapkan, & Reset Katrol | Semua jadwal | Hanya mapel/kelas ampuannya (selama belum `is_recapped`) | Read-Only + Lihat Audit Log |
| Analisis Butir Soal & Perbandingan Antar Rombel | Semua jadwal | Hanya mapel/kelas ampuannya | Semua jadwal (Read-Only + Cetak) |
| Flag Soal Bermasalah ke Bank Soal | Semua Bank Soal | Hanya Bank Soal miliknya | Read-Only |
| Re-grade / Bonuskan Soal Setelah Ujian | Ya (tercatat di Audit Log) | Opsional (hanya jika diizinkan kebijakan & belum `is_recapped`) | Read-Only |
| Leger Lintas Mapel & Ekspor Excel Multi-Sheet / RDM | Semua rombel & mapel | Rombel/mapel ampuannya (Wali Kelas melihat seluruh mapel rombelnya) | Semua rombel (Read-Only + Unduh) |
| Kunci / Buka Kunci Rekap Final (`is_recapped`) | Ya | Ditolak (403) | Ditolak (403) |

---

## 5. Penyelarasan Arsitektur & Kebutuhan Teknis di `absensi-laravel`

Untuk menjaga arsitektur *Modular Monolith* pada branch `feat/cbt-module` tetap bersih dan terisolasi:

1. **Penyesuaian Skema Minimal (`cbt_*`):**
   * Pastikan `cbt_student_scores` menyimpan `raw_score` (nilai murni) terpisah dari `final_score` / `katrol_score` serta metadata katrol (`katrol_method`, `katrol_params`, `katrol_by`, `katrol_at`) agar fitur *Undo* dan audit berjalan tanpa kehilangan data asli.
   * Tambahkan kolom catatan koreksi opsional pada `cbt_student_questions` (mis. `grader_note`) dan penanda revisi pada `cbt_questions` (mis. `needs_revision`, `revision_note`) untuk integrasi hasil analisis butir soal.
   * Tambahkan tabel atau log audit ringan (`cbt_grade_audits`) untuk mencatat aksi sensitif: penerapan/reset katrol, *re-grade* kunci jawaban, dan *lock/unlock* rekap.
2. **Pemisahan Service Domain (`app/Services/Cbt/`):**
   * `CbtGradingService` — menangani koreksi per soal, pengelompokan isian singkat, dan *re-grade* aman dalam transaksi database.
   * `CbtKatrolService` — menangani perhitungan simulasi *dry-run* (*before/after*), penerapan katrol, dan reset ke nilai asli.
   * `CbtItemAnalysisService` — menghitung $P$, $D$, KR-20/Cronbach's Alpha, efektivitas pengecoh, anomali kunci, dan perbandingan antar rombel setingkat.
   * `CbtRecapExportService` — membangun workbook Excel multi-sheet (`.xlsx`) dan data Leger lintas mapel serta preset RDM.
3. **Standar UI & PDF (`AGENTS.md`):**
   * Antarmuka tetap mengikuti **Tailwind CSS v4 Neo-Brutalism** yang responsif (tabel dengan `tabular-nums`, sticky header, dan tampilan kartu ringkas di perangkat mobile).
   * Seluruh ekspor PDF wajib menggunakan komponen kop surat standar `<x-kop-surat :useBase64="true" />` / `{!! kop_surat('pdf_html') !!}`.

---

## 6. Roadmap Prioritas Implementasi (Bertahap)

| Fase | Prioritas | Cakupan Fitur | Dampak Langsung |
| :--- | :---: | :--- | :--- |
| **Fase 1 (Quick Wins)** | **P1** | Lembar Jawab Detail per Siswa, Koreksi Esai per Nomor Soal + Mode Anonim, Simulasi Katrol *Before/After* + Reset, dan Guard Progres Koreksi | Langsung memangkas waktu kerja guru & mencegah salah katrol |
| **Fase 2 (Deep Analytics)** | **P1–P2** | Detail Analisis Butir Soal ($P$, $D$, Pengecoh, Deteksi Salah Kunci), Perbandingan Antar Rombel Setingkat, *Flag* ke Bank Soal, & PDF Analisis Siap Supervisi/PKKM | Memenuhi kebutuhan mutu soal & dokumen fisik PKKM/Supervisi |
| **Fase 3 (Leger & RDM)** | **P2** | Leger Lintas Mapel per Rombel, Excel Multi-Sheet (termasuk Sheet Preset RDM & Remedial), Matriks Kesiapan Rekap, *Lock/Unlock*, serta *Re-grade* Aman + Audit Log | Menyatukan alur pasca-ujian hingga siap masuk rapor RDM |
