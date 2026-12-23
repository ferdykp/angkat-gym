<?php

namespace App\Enums;

enum Equipment: string
{
    use HasLabel;

    case Barbell = 'barbell';
    case Dumbbell = 'dumbbell';
    case Cable = 'cable';
    case Machine = 'machine';
    case Bodyweight = 'bodyweight';
    case Kettlebell = 'kettlebell';
    case Band = 'band';
    case EzBar = 'ez_bar';
    case MedicineBall = 'medicine_ball';
    case ExerciseBall = 'exercise_ball';
    case FoamRoll = 'foam_roll';
    case Other = 'other';
}
