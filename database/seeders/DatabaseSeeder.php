<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MuscleSeeder::class);
        Artisan::call('exercises:import', [], $this->command?->getOutput());
    }
}
