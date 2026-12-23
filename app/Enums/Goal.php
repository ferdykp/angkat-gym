<?php

namespace App\Enums;

enum Goal: string
{
    use HasLabel;

    case BuildMuscle = 'build_muscle';
    case LoseFat = 'lose_fat';
    case GetStronger = 'get_stronger';
    case StayFit = 'stay_fit';
}
