<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cbt_student_questions', 'grader_note')) {
            Schema::table('cbt_student_questions', function (Blueprint $table): void {
                $table->text('grader_note')->nullable()->after('is_manual_graded');
            });
        }

        if (! Schema::hasTable('cbt_grade_audits')) {
            Schema::create('cbt_grade_audits', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('cbt_schedule_id')->constrained('cbt_schedules')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 50);
                $table->string('summary', 255);
                $table->json('payload')->nullable();
                $table->timestamps();

                $table->index(['cbt_schedule_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cbt_grade_audits');

        if (Schema::hasColumn('cbt_student_questions', 'grader_note')) {
            Schema::table('cbt_student_questions', function (Blueprint $table): void {
                $table->dropColumn('grader_note');
            });
        }
    }
};
