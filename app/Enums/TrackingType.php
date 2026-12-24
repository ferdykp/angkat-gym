<?php

namespace App\Enums;

enum TrackingType: string
{
    use HasLabel;

    case WeightReps = 'weight_reps';
    case BodyweightReps = 'bodyweight_reps';
    case Duration = 'duration';
    case DistanceDuration = 'distance_duration';

    /** Logged by time (and distance) instead of weight × reps: no volume or e1RM. */
    public function isTimed(): bool
    {
        return $this === self::Duration || $this === self::DistanceDuration;
    }
}
