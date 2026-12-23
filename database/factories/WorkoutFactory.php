<?php

namespace Database\Factories;

use App\Enums\WorkoutStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class WorkoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'client_uuid' => (string) Str::uuid(),
            'name' => 'Push',
            'status' => WorkoutStatus::Active,
            'started_at' => now()->subHour(),
        ];
    }

    public function finished(): static
    {
        return $this->state(fn () => [
            'status' => WorkoutStatus::Finished,
            'finished_at' => now(),
            'duration_seconds' => 3600,
        ]);
    }
}
