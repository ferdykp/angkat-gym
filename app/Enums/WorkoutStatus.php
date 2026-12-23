<?php

namespace App\Enums;

enum WorkoutStatus: string
{
    use HasLabel;

    case Active = 'active';
    case Paused = 'paused';
    case Finished = 'finished';
}
