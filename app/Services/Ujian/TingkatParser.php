<?php

namespace App\Services\Ujian;

class TingkatParser
{
    /**
     * Mengurai input multi-format tingkat/kelas menjadi daftar angka tingkat kanonik ('1'..'6') yang unik dan terurut.
     *
     * @param  string|int|array<int, mixed>|null  $input
     * @return array<int, string>
     */
    public static function parse(string|int|array|null $input): array
    {
        if (is_array($input)) {
            $collected = [];
            foreach ($input as $item) {
                if (is_scalar($item)) {
                    foreach (self::parse((string) $item) as $lvl) {
                        $collected[$lvl] = $lvl;
                    }
                }
            }

            $result = array_values($collected);
            sort($result, SORT_NATURAL);

            return $result;
        }

        $raw = trim((string) ($input ?? ''));
        if ($raw === '') {
            return [];
        }

        $lower = mb_strtolower($raw);

        if (in_array($lower, ['semua', 'semua tingkat', 'semua kelas', 'all', '123456'], true)) {
            return ['1', '2', '3', '4', '5', '6'];
        }

        if (in_array($lower, ['rendah', 'bawah', '123'], true)) {
            return ['1', '2', '3'];
        }

        if (in_array($lower, ['atas', 'tinggi', '456'], true)) {
            return ['4', '5', '6'];
        }

        $levels = [];

        // Tangani pola rentang seperti "3-6", "3 - 6", "4 s/d 6", "4 sd 6", "4 s.d. 6"
        $normalizedRange = preg_replace('/\b(?:s\.?\s*\/?\s*d\.?|sampai(?:\s+dengan)?|hingga)\b/iu', '-', $lower) ?? $lower;
        if (preg_match_all('/([1-6])\s*[-–—]\s*([1-6])/', $normalizedRange, $rangeMatches, PREG_SET_ORDER)) {
            foreach ($rangeMatches as $match) {
                $start = (int) $match[1];
                $end = (int) $match[2];
                if ($start > $end) {
                    [$start, $end] = [$end, $start];
                }
                for ($i = $start; $i <= $end; $i++) {
                    $levels[(string) $i] = (string) $i;
                }
            }
        }

        // Tangani angka tunggal 1..6 yang tersisa (contoh: "Tingkat 3, 4, 5, 6", "1 & 2", "Kelas 4")
        if (preg_match_all('/\b([1-6])\b/', $normalizedRange, $digitMatches)) {
            foreach ($digitMatches[1] as $d) {
                $levels[$d] = $d;
            }
        }

        // Fallback untuk format rapat tanpa batas kata seperti "3,4,5,6" atau "4A"
        if ($levels === [] && preg_match_all('/([1-6])/', $normalizedRange, $fallbackMatches)) {
            foreach ($fallbackMatches[1] as $d) {
                $levels[$d] = $d;
            }
        }

        $result = array_values($levels);
        sort($result, SORT_NATURAL);

        return $result;
    }

    /**
     * Mengembalikan tepat 1 tingkat kanonik ('1'..'6') atau null jika kosong / multi-tingkat.
     */
    public static function parseSingle(string|int|null $input): ?string
    {
        $parsed = self::parse($input);

        return count($parsed) === 1 ? $parsed[0] : null;
    }
}
