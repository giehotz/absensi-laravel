<?php

namespace App\Http\Controllers\Ujian\Concerns;

use App\Models\SchoolClass;
use App\Models\Ujian\UjianPeriode;
use Illuminate\Http\Request;

trait ResolvesUjianMode
{
    protected function resolveOperationalMode(Request $request): string
    {
        $requested = $request->query('mode');

        if (! in_array($requested, ['tertulis', 'cbt'], true) && $request->query('tab') === 'cbt') {
            $requested = 'cbt';
        }

        if (in_array($requested, ['tertulis', 'cbt'], true)) {
            $request->session()->put('ujian_operational_mode', $requested);

            return $requested;
        }

        $stored = $request->session()->get('ujian_operational_mode', 'tertulis');

        return in_array($stored, ['tertulis', 'cbt'], true) ? $stored : 'tertulis';
    }

    /**
     * Tentukan apakah sebuah rombel termasuk mode target pada periode aktif.
     *
     * @param  array<int, string>  $fallbackLevels
     */
    protected function classMatchesMode(
        SchoolClass $schoolClass,
        ?UjianPeriode $periode,
        string $mode,
        array $fallbackLevels = []
    ): bool {
        if ($periode && ! empty($periode->metode_ujian_rules)) {
            return $periode->resolveMetodeFor($schoolClass->level, (int) $schoolClass->id) === $mode;
        }

        if (! empty($fallbackLevels)) {
            return in_array((string) $schoolClass->level, $fallbackLevels, true);
        }

        if ($periode) {
            return $periode->resolveMetodeFor($schoolClass->level, (int) $schoolClass->id) === $mode;
        }

        return $mode === 'cbt' ? (int) $schoolClass->level >= 4 : (int) $schoolClass->level < 4;
    }
}
