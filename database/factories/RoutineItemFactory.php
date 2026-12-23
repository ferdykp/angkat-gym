<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\Routine;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoutineItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'routine_id' => Routine::factory(),
            'exercise_id' => Exercise::factory(),
            'sort_order' => 0,
            'target_sets' => 3,
            'target_reps' => 10,
            'rest_seconds' => 90,
        ];
    }
}
