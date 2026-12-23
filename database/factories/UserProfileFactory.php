<?php

namespace Database\Factories;

use App\Enums\EquipmentLevel;
use App\Enums\Experience;
use App\Enums\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'gender' => 'male',
            'birth_year' => 1995,
            'height_cm' => 175,
            'weight_kg' => 72,
            'target_weight_kg' => 70,
            'goal' => Goal::BuildMuscle,
            'experience' => Experience::Intermediate,
            'equipment_level' => EquipmentLevel::Gym,
            'focus_areas' => ['chest'],
            'days_per_week' => 3,
            'training_days' => [1, 3, 5],
            'session_minutes' => 60,
            'bench_1rm' => 80,
            'squat_1rm' => 100,
            'deadlift_1rm' => 120,
            'limitations' => [],
            'motivations' => [],
            'has_seen_workout_guide' => true,
        ];
    }
}
