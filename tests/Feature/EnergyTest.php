<?php

use App\Models\BodyMeasurement;
use App\Models\Exercise;
use App\Models\Workout;
use App\Models\WorkoutSet;
use App\Services\EnergyCalculator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

beforeEach(function () {
    app()->setLocale('en');
    $this->energy = app(EnergyCalculator::class);
    Carbon::setTestNow('2026-06-15 12:00:00');
});

afterEach(fn () => Carbon::setTestNow());

/** A workout in memory: $sets = list of [set_type, distance_m, duration_seconds]. */
function energyWorkout(int $seconds, array $sets): Workout
{
    $w = new Workout(['duration_seconds' => $seconds]);

    return $w->setRelation('sets', collect($sets)->map(fn ($s) => new WorkoutSet([
        'set_type' => $s[0] ?? 'normal', 'distance_m' => $s[1] ?? null, 'duration_seconds' => $s[2] ?? null, 'is_completed' => true,
    ])));
}

it('picks the MET from work density and counts cardio time separately', function () {
    expect($this->energy->workoutKcal(energyWorkout(3600, array_fill(0, 20, ['normal'])), 80))->toBe(480) // vigorous 6.0
        ->and($this->energy->workoutKcal(energyWorkout(3600, array_fill(0, 10, ['normal'])), 80))->toBe(400)  // moderate 5.0
        ->and($this->energy->workoutKcal(energyWorkout(3600, [['normal'], ['warmup'], ['warmup']]), 80))->toBe(280) // light 3.5
        // 20 min run at MET 7 + 10 min with 4 sets (vigorous).
        ->and($this->energy->workoutKcal(energyWorkout(1800, [['normal', 5000, 1200], ...array_fill(0, 4, ['normal'])]), 80))->toBe(267)
        ->and($this->energy->workoutKcal(energyWorkout(0, []), 80))->toBe(0);
});

it('compares calories with food', function () {
    expect($this->energy->foodEquivalent(600))->toBe('2 slices of pizza')
        ->and($this->energy->foodEquivalent(430))->toBe('1.5 slices of pizza')
        ->and($this->energy->foodEquivalent(250))->toBe('1 bowl of rice')
        ->and($this->energy->foodEquivalent(50))->toBeNull();
});

it('builds a daily target with macros, water and a goal date', function () {
    $user = onboardedUser(['locale' => 'en', 'gender' => 'male', 'birth_year' => 1996, 'height_cm' => 180, 'weight_kg' => 80, 'days_per_week' => 4, 'goal' => 'build_muscle', 'target_weight_kg' => 85]);
    $plan = $this->energy->plan($user);

    // BMR 10·80 + 6.25·180 − 5·30 + 5 = 1780; × 1.55 = 2759; + 300 → 3060.
    expect($plan)->toMatchArray(['bmr' => 1780, 'tdee' => 2759, 'target' => 3060, 'adjust' => 301, 'protein' => 160, 'fat' => 85, 'carbs' => 414, 'water_ml' => 2800, 'weekly_kg' => 0.27, 'floor' => false])
        ->and($plan['eta']->toDateString())->toBe('2026-10-23');

    // A newer logged weight wins over the profile.
    BodyMeasurement::factory()->for($user)->create(['measured_on' => '2026-06-10', 'weight_kg' => 90]);
    expect($this->energy->plan($user->fresh())['kg'])->toBe(90.0)
        ->and($this->energy->plan($user->fresh())['eta'])->toBeNull(); // already past 85 while gaining
});

it('never drops below a safe minimum and needs age, height and gender', function () {
    $user = onboardedUser(['locale' => 'en', 'gender' => 'female', 'birth_year' => 1966, 'height_cm' => 150, 'weight_kg' => 45, 'days_per_week' => 2, 'goal' => 'lose_fat']);
    expect($this->energy->plan($user))->toMatchArray(['target' => 1200, 'floor' => true]);

    $user->profile->update(['height_cm' => null]);
    expect($this->energy->plan($user->fresh()))->toBeNull();
    $this->actingAs($user)->get('/nutrition')->assertOk()->assertSee(__('Complete profile'));
});

it('stores calories when a workout finishes and shows them around the app', function () {
    $user = onboardedUser(['locale' => 'en', 'gender' => 'male', 'birth_year' => 1996, 'height_cm' => 180, 'weight_kg' => 80, 'days_per_week' => 4, 'goal' => 'build_muscle']);
    $exercise = Exercise::factory()->create();
    $uuid = (string) Str::uuid();
    $this->actingAs($user)->putJson("/workouts/{$uuid}/sync", [
        'name' => 'Push', 'status' => 'finished', 'started_at' => now()->subHour()->toIso8601String(), 'finished_at' => now()->toIso8601String(), 'elapsed_seconds' => 3600,
        'exercises' => [['exercise_id' => $exercise->id, 'rest_seconds' => 90, 'sets' => array_fill(0, 20, ['set_type' => 'normal', 'weight_kg' => 60, 'reps' => 10, 'is_completed' => true])]],
    ])->assertOk();

    $workout = Workout::where('client_uuid', $uuid)->first();
    expect($workout->calories_kcal)->toBe(480);

    $this->get("/workouts/{$uuid}")->assertOk()->assertSee(__('Energy burned'))->assertSee('1.5 slices of pizza');
    $this->get('/nutrition')->assertOk()->assertSee('3,060')->assertSee('480');
    $this->get('/training')->assertOk()->assertSee(__('Daily fuel'));
    $this->get('/report/recap?period=2026-06')->assertOk()->assertSee('480 kcal');
    $this->get('/me')->assertOk()->assertSee(__('Nutrition plan'));
});
