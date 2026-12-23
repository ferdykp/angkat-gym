<?php

namespace App\Enums;

enum EquipmentLevel: string
{
    use HasLabel;

    case Gym = 'gym';
    case Dumbbell = 'dumbbell';
    case Bodyweight = 'bodyweight';
}
