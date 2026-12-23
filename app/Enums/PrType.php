<?php

namespace App\Enums;

enum PrType: string
{
    use HasLabel;

    case MaxWeight = 'max_weight';
    case E1rm = 'e1rm';
    case SetVolume = 'set_volume';
    case MaxReps = 'max_reps';
}
