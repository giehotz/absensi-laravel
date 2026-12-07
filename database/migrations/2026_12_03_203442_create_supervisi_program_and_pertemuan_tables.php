<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supervisi_programs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('nomor_dokumen')->nullable();
            $table->string('judul');
            $table->text('dasar_hukum');
            $table->text('latar_belakang');
            $table->text('tujuan');
            $table->text('ruang_lingkup');
            $table->text('sasaran');
            $table->text('pendekatan_metode');
            $table->text('prinsip_supervisi');
            $table->text('indikator_keberhasilan');
            $table->json('jadwal_rencana')->nullable();
            $table->text('penutup')->nullable();
            $table->string('pengawas_nama')->nullable();
            $table->string('pengawas_nip')->nullable();
            $table->string('komite_nama')->nullable();
            $table->date('tanggal_penetapan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supervisi_pertemuans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->nullable()->constrained('supervisi_jadwal')->nullOnDelete();
            $table->string('jenis_pertemuan', 40);
            $table->string('nomor_surat')->nullable();
            $table->string('perihal');
            $table->date('tanggal');
            $table->time('waktu_mulai')->nullable();
            $table->time('waktu_selesai')->nullable();
            $table->string('tempat')->nullable();
            $table->string('pimpinan_rapat')->nullable();
            $table->string('notulis')->nullable();
            $table->string('perwakilan_guru')->nullable();
            $table->text('agenda');
            $table->text('susunan_acara')->nullable();
            $table->text('notulen')->nullable();
            $table->text('kesepakatan')->nullable();
            $table->json('daftar_hadir')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisi_pertemuans');
        Schema::dropIfExists('supervisi_programs');
    }
};
