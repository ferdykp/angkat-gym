<?php

namespace Database\Factories;

use App\Enums\RoutineSource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoutineFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'name' => 'Latihan Baru 1', 'source' => RoutineSource::Custom];
    }
}
