<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('cbt_questions', 'needs_revision')) {
            Schema::table('cbt_questions', function (Blueprint $table): void {
                $table->boolean('needs_revision')->default(false)->after('is_displayed');
                $table->text('revision_note')->nullable()->after('needs_revision');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cbt_questions', 'needs_revision')) {
            Schema::table('cbt_questions', function (Blueprint $table): void {
                $table->dropColumn(['needs_revision', 'revision_note']);
            });
        }
    }
};
