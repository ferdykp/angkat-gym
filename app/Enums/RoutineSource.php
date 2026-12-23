<?php

namespace App\Enums;

enum RoutineSource: string
{
    use HasLabel;

    case Plan = 'plan';
    case Custom = 'custom';
}
