<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cbt_student_durations', function (Blueprint $table): void {
            $table->string('receipt_code', 32)->nullable()->unique()->after('finished_at');
            $table->string('receipt_hash', 64)->nullable()->after('receipt_code');
        });
    }

    public function down(): void
    {
        Schema::table('cbt_student_durations', function (Blueprint $table): void {
            $table->dropUnique(['receipt_code']);
            $table->dropColumn(['receipt_code', 'receipt_hash']);
        });
    }
};
