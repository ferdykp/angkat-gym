<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BodyMeasurementFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'measured_on' => now()->toDateString(), 'weight_kg' => 72];
    }
}
