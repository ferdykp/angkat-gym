<?php

namespace App\Support;

final class Formula
{
    /** Epley overestimates past ~12 reps, so higher-rep sets never count toward an e1RM record or chart. */
    public const E1RM_MAX_REPS = 12;

    /** Epley estimated 1RM, rounded to 0.5 kg. */
    public static function e1rm(float $weightKg, int $reps): float
    {
        if ($weightKg <= 0 || $reps <= 0) {
            return 0.0;
        }

        return round($weightKg * (1 + $reps / 30) * 2) / 2;
    }

    /** Inverse Epley: weight you can lift for $reps given a 1RM. */
    public static function weightForReps(float $oneRm, int $reps): float
    {
        return $oneRm / (1 + $reps / 30);
    }

    public static function bmi(float $weightKg, float $heightCm): float
    {
        return round($weightKg / (($heightCm / 100) ** 2), 1);
    }

    public static function roundTo(float $value, float $step): float
    {
        return round($value / $step) * $step;
    }
}
