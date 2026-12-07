<?php

namespace App\Services;

class StringSimilarity
{
    public static function ratio(string $a, string $b): float
    {
        $a = mb_strtolower(trim($a));
        $b = mb_strtolower(trim($b));

        if ($a === '' || $b === '') {
            return 0.0;
        }

        if ($a === $b) {
            return 1.0;
        }

        similar_text($a, $b, $percent);

        return min(1.0, max(0.0, $percent / 100));
    }

    public static function bestAgainstHaystack(string $needle, array $candidates): float
    {
        $best = 0.0;
        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                continue;
            }
            $best = max($best, self::ratio($needle, $candidate));
        }

        return $best;
    }
}