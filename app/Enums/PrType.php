<?php

namespace App\Enums;

use App\Support\Units;

enum PrType: string
{
    use HasLabel;

    case MaxWeight = 'max_weight';
    case E1rm = 'e1rm';
    case SetVolume = 'set_volume';
    case MaxReps = 'max_reps';
    case MaxDuration = 'max_duration';
    case MaxDistance = 'max_distance';

    public function format(float $value, ?string $weightUnit = null): string
    {
        return match ($this) {
            self::MaxReps => (int) $value.' reps',
            self::SetVolume => Units::volume($value, $weightUnit),
            self::MaxDuration => Units::duration((int) $value),
            self::MaxDistance => Units::distance((int) $value),
            default => Units::weight($value, $weightUnit),
        };
    }
}
