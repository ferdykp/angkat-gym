<?php

namespace App\Support;

/** Storage is always metric; these convert for display only. */
final class Units
{
    public const LBS_PER_KG = 2.20462;

    public static function weightUnit(): string
    {
        return auth()->user()?->profile?->weight_unit ?? 'kg';
    }

    public static function weight(?float $kg, ?string $unit = null): string
    {
        if ($kg === null) {
            return '—';
        }
        $unit ??= self::weightUnit();
        $value = $unit === 'lbs' ? $kg * self::LBS_PER_KG : $kg;

        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',').' '.$unit;
    }

    public static function volume(float $kg, ?string $unit = null): string
    {
        $unit ??= self::weightUnit();
        $value = $unit === 'lbs' ? $kg * self::LBS_PER_KG : $kg;

        return number_format($value, 0, ',', '.').' '.$unit;
    }
}
