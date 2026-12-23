<?php

namespace Database\Factories;

use App\Enums\Equipment;
use App\Enums\TrackingType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExerciseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'source_id' => $this->faker->unique()->slug(3),
            'name' => ucfirst($this->faker->unique()->words(3, true)),
            'equipment' => Equipment::Barbell,
            'mechanic' => 'compound',
            'category' => 'strength',
            'level' => 'beginner',
            'tracking_type' => TrackingType::WeightReps,
            'instructions' => ['Step one.', 'Step two.'],
            'images' => [],
        ];
    }

    public function custom(User $user): static
    {
        return $this->state(['user_id' => $user->id, 'source_id' => null]);
    }
}
