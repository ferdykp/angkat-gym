<?php

namespace Database\Seeders;

use App\Models\Muscle;
use Illuminate\Database\Seeder;

class MuscleSeeder extends Seeder
{
    /** slug => [name, name_id, body_side, group]; slug = Str::slug(free-exercise-db muscle name). */
    public const MUSCLES = [
        'chest' => ['Chest', 'Dada', 'front', 'chest'],
        'shoulders' => ['Shoulders', 'Bahu', 'both', 'shoulders'],
        'biceps' => ['Biceps', 'Bisep', 'front', 'arms'],
        'triceps' => ['Triceps', 'Trisep', 'back', 'arms'],
        'forearms' => ['Forearms', 'Lengan bawah', 'both', 'arms'],
        'abdominals' => ['Abdominals', 'Perut', 'front', 'core'],
        'quadriceps' => ['Quadriceps', 'Paha depan', 'front', 'legs'],
        'adductors' => ['Adductors', 'Paha dalam', 'front', 'legs'],
        'abductors' => ['Abductors', 'Pinggul luar', 'front', 'legs'],
        'hamstrings' => ['Hamstrings', 'Paha belakang', 'back', 'legs'],
        'calves' => ['Calves', 'Betis', 'back', 'legs'],
        'glutes' => ['Glutes', 'Bokong', 'back', 'glutes'],
        'lats' => ['Lats', 'Latissimus', 'back', 'back'],
        'middle-back' => ['Middle back', 'Punggung tengah', 'back', 'back'],
        'lower-back' => ['Lower back', 'Punggung bawah', 'back', 'back'],
        'traps' => ['Traps', 'Trapezius', 'both', 'back'],
        'neck' => ['Neck', 'Leher', 'both', 'shoulders'],
    ];

    public function run(): void
    {
        foreach (self::MUSCLES as $slug => [$name, $nameId, $side, $group]) {
            Muscle::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'name_id' => $nameId,
                'body_side' => $side,
                'group' => $group,
            ]);
        }
    }
}
