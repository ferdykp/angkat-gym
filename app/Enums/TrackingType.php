<?php

namespace App\Enums;

enum TrackingType: string
{
    use HasLabel;

    case WeightReps = 'weight_reps';
    case BodyweightReps = 'bodyweight_reps';
    case Duration = 'duration';
}
