<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Backfill idempoten: jadwal yang sudah terhubung dengan cbt_schedules -> 'cbt'
        DB::table('ujian_jadwal')
            ->whereExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('cbt_schedules')
                    ->whereColumn('cbt_schedules.ujian_jadwal_id', 'ujian_jadwal.id');
            })
            ->where(function ($query): void {
                $query->whereNull('metode_ujian')
                    ->orWhere('metode_ujian', '!=', 'cbt');
            })
            ->update(['metode_ujian' => 'cbt']);

        // Sisanya yang belum valid -> 'tertulis'
        DB::table('ujian_jadwal')
            ->where(function ($query): void {
                $query->whereNull('metode_ujian')
                    ->orWhereNotIn('metode_ujian', ['tertulis', 'cbt']);
            })
            ->update(['metode_ujian' => 'tertulis']);
    }

    public function down(): void
    {
        // Backfill data aman dan idempoten; tidak perlu rollback destruktif.
    }
};
