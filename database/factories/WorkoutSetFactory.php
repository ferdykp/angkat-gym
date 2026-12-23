<?php

namespace Database\Factories;

use App\Enums\SetType;
use App\Models\Exercise;
use App\Models\Workout;
use Illuminate\Database\Eloquent\Factories\Factory;

class WorkoutSetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workout_id' => Workout::factory(),
            'exercise_id' => Exercise::factory(),
            'exercise_position' => 0,
            'position' => 0,
            'set_type' => SetType::Normal,
            'weight_kg' => 60,
            'reps' => 10,
            'is_completed' => true,
        ];
    }
}
