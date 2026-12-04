<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cbt_schedules', function (Blueprint $table): void {
            $table->dropForeign(['cbt_question_bank_id']);
            $table->unsignedBigInteger('cbt_question_bank_id')->nullable()->change();
            $table->foreign('cbt_question_bank_id')
                ->references('id')
                ->on('cbt_question_banks')
                ->restrictOnDelete();

            $table->unique('ujian_jadwal_id', 'uq_cbt_schedules_ujian_jadwal_id');
        });
    }

    public function down(): void
    {
        Schema::table('cbt_schedules', function (Blueprint $table): void {
            $table->dropUnique('uq_cbt_schedules_ujian_jadwal_id');

            $table->dropForeign(['cbt_question_bank_id']);
            $table->unsignedBigInteger('cbt_question_bank_id')->nullable(false)->change();
            $table->foreign('cbt_question_bank_id')
                ->references('id')
                ->on('cbt_question_banks')
                ->restrictOnDelete();
        });
    }
};
