<?php

use App\Enums\RoutineSource;
use App\Models\User;
use Database\Seeders\MuscleSeeder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->seed(MuscleSeeder::class);
    $dest = storage_path('framework/testing/onb-images');
    $this->artisan('exercises:import', ['--images' => '/nonexistent', '--dest' => $dest]);
    File::deleteDirectory($dest);
});

function answers(array $overrides = []): array
{
    return array_replace_recursive([
        'gender' => 'female', 'goal' => 'build_muscle', 'experience' => 'intermediate', 'birth_year' => 1996,
        'height_cm' => 165, 'weight_kg' => 60, 'target_weight_kg' => 58, 'focus_areas' => ['glutes', 'legs'],
        'equipment_level' => 'gym', 'days_per_week' => 4, 'training_days' => [1, 2, 4, 5], 'session_minutes' => 60,
        'beginner' => false, 'lifts' => ['bench' => ['weight' => 40, 'reps' => 5], 'squat' => ['weight' => 60, 'reps' => 5], 'deadlift' => ['weight' => null, 'reps' => 5]],
        'limitations' => [], 'motivations' => ['health'], 'weight_unit' => 'kg', 'length_unit' => 'cm',
    ], $overrides);
}

it('stores the profile, first weigh-in and a generated plan', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/onboarding', answers())->assertCreated()->assertJsonPath('redirect', route('onboarding.result'));

    $profile = $user->fresh()->profile;
    expect($profile->bench_1rm)->toBe(46.5)      // 40 * (1 + 5/30) = 46.67 -> 46.5
        ->and($profile->deadlift_1rm)->toBeNull()
        ->and($profile->focus_areas)->toBe(['glutes', 'legs'])
        ->and($user->bodyMeasurements()->count())->toBe(1)
        ->and($user->routines()->where('source', RoutineSource::Plan)->count())->toBe(4);

    $this->get('/onboarding/result')->assertOk()->assertSee('8-week 1RM projection');
    $this->get('/onboarding')->assertRedirect('/training');
    $this->get('/training')->assertOk()->assertSee('Day 1');
    $this->postJson('/onboarding', answers())->assertStatus(409);
});

it('stores whole-body focus on its own', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->postJson('/onboarding', answers(['focus_areas' => ['full', 'chest']]))->assertCreated();

    expect($user->fresh()->profile->focus_areas)->toBe(['full']);
    $this->get('/onboarding/result')->assertOk()->assertSee('Full body');
});

it('ignores lifts for beginners and validates answers', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->postJson('/onboarding', answers(['beginner' => true]))->assertCreated();
    expect($user->fresh()->profile->bench_1rm)->toBeNull();

    $this->actingAs(User::factory()->create())->postJson('/onboarding', answers(['goal' => 'fly', 'days_per_week' => 9, 'height_cm' => 20]))
        ->assertJsonValidationErrors(['goal', 'days_per_week', 'height_cm']);
});
