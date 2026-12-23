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

        return self::number($value, 1).' '.$unit;
    }

    public static function volume(float $kg, ?string $unit = null): string
    {
        $unit ??= self::weightUnit();
        $value = $unit === 'lbs' ? $kg * self::LBS_PER_KG : $kg;

        return self::number($value).' '.$unit;
    }

    /** Locale-aware number: 1,020.5 (en) / 1.020,5 (id); trailing decimal zeros dropped. */
    public static function number(float|int $value, int $decimals = 0): string
    {
        [$point, $thousands] = app()->getLocale() === 'id' ? [',', '.'] : ['.', ','];
        $text = number_format($value, $decimals, $point, $thousands);

        return $decimals > 0 ? rtrim(rtrim($text, '0'), $point) : $text;
    }
}
