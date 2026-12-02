<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ujian_periode', function (Blueprint $table) {
            $table->json('metode_ujian_rules')->nullable()->after('izinkan_pengisian_awal');
        });

        Schema::table('ujian_jadwal', function (Blueprint $table) {
            $table->string('metode_ujian', 20)->default('tertulis')->after('jenis_soal');
            $table->index(['ujian_periode_id', 'metode_ujian'], 'idx_ujian_jadwal_periode_metode');
        });
    }

    public function down(): void
    {
        Schema::table('ujian_jadwal', function (Blueprint $table) {
            $table->dropIndex('idx_ujian_jadwal_periode_metode');
            $table->dropColumn('metode_ujian');
        });

        Schema::table('ujian_periode', function (Blueprint $table) {
            $table->dropColumn('metode_ujian_rules');
        });
    }
};
