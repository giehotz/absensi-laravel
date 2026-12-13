<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assessment_scores', function (Blueprint $table): void {
            if (! Schema::hasColumn('assessment_scores', 'nilai_asli')) {
                $table->decimal('nilai_asli', 5, 2)->nullable()->after('score');
            }
            if (! Schema::hasColumn('assessment_scores', 'is_katrol')) {
                $table->boolean('is_katrol')->default(false)->after('nilai_asli');
            }
            if (! Schema::hasColumn('assessment_scores', 'katrol_meta')) {
                $table->json('katrol_meta')->nullable()->after('is_katrol');
            }
        });

        // Idempotent backfill agar seluruh nilai lama tetap memiliki arsip nilai_asli tanpa mengubah score akhir.
        DB::table('assessment_scores')
            ->whereNotNull('score')
            ->whereNull('nilai_asli')
            ->update(['nilai_asli' => DB::raw('score')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_scores', function (Blueprint $table): void {
            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('assessment_scores', 'katrol_meta') ? 'katrol_meta' : null,
                Schema::hasColumn('assessment_scores', 'is_katrol') ? 'is_katrol' : null,
                Schema::hasColumn('assessment_scores', 'nilai_asli') ? 'nilai_asli' : null,
            ]));

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
