<?php

namespace App\Support;

use App\Enums\TrackingType;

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

    public static function distanceUnit(): string
    {
        return (auth()->user()?->profile?->length_unit ?? 'cm') === 'ft' ? 'mi' : 'km';
    }

    public static function distance(?int $meters, ?string $unit = null): string
    {
        if (! $meters) {
            return '—';
        }
        $unit ??= self::distanceUnit();

        return self::number($meters / ($unit === 'mi' ? 1609.344 : 1000), 2).' '.$unit;
    }

    /** 0:45, 15:00, 1:05:00 */
    public static function duration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        $h = intdiv($seconds, 3600);
        $clock = sprintf('%d:%02d', intdiv($seconds % 3600, 60), $seconds % 60);

        return $h ? $h.':'.str_pad($clock, 5, '0', STR_PAD_LEFT) : $clock;
    }

    /** One logged set as text, by the exercise's tracking type. */
    public static function set(TrackingType $type, ?float $weightKg, ?int $reps, ?int $seconds, ?int $meters = null): string
    {
        return match ($type) {
            TrackingType::Duration => self::duration($seconds),
            TrackingType::DistanceDuration => implode(' · ', array_filter([
                $meters ? self::distance($meters) : null, $seconds ? self::duration($seconds) : null,
            ])) ?: '—',
            default => ($weightKg ? self::weight($weightKg).' × ' : '').($reps ?? '—'),
        };
    }

    /** Locale-aware number: 1,020.5 (en) / 1.020,5 (id); trailing decimal zeros dropped. */
    public static function number(float|int $value, int $decimals = 0): string
    {
        [$point, $thousands] = app()->getLocale() === 'id' ? [',', '.'] : ['.', ','];
        $text = number_format($value, $decimals, $point, $thousands);

        return $decimals > 0 ? rtrim(rtrim($text, '0'), $point) : $text;
    }
}
