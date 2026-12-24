<?php

use App\Models\BodyMeasurement;
use App\Models\Exercise;
use App\Models\Muscle;
use App\Services\WorkoutStats;
use Database\Seeders\MuscleSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(MuscleSeeder::class);
    $this->user = onboardedUser(['week_starts_on' => 1, 'height_cm' => 180, 'days_per_week' => 3]);
    $this->bench = Exercise::factory()->create();
    $this->bench->muscles()->attach(Muscle::where('slug', 'chest')->value('id'), ['role' => 'primary']);
    $this->bench->muscles()->attach(Muscle::where('slug', 'triceps')->value('id'), ['role' => 'secondary']);
    $this->stats = app(WorkoutStats::class);
    Carbon::setTestNow('2026-12-23 18:00:00'); // Wednesday
});

afterEach(fn () => Carbon::setTestNow());

function finishWorkout($test, string $at, array $sets, int $seconds = 3600): void
{
    Carbon::setTestNow($at);
    $test->actingAs($test->user)->putJson('/workouts/'.Str::uuid().'/sync', [
        'name' => 'W', 'status' => 'finished', 'started_at' => now()->subSeconds($seconds)->toIso8601String(),
        'finished_at' => now()->toIso8601String(), 'elapsed_seconds' => $seconds,
        'exercises' => [['exercise_id' => $test->bench->id, 'rest_seconds' => 90, 'sets' => collect($sets)->map(fn ($s) => [
            'set_type' => $s[2] ?? 'normal', 'weight_kg' => $s[0], 'reps' => $s[1], 'is_completed' => true,
        ])->all()]],
    ])->assertOk();
    Carbon::setTestNow('2026-12-23 18:00:00');
}

it('computes totals, week, streak and calendar', function () {
    finishWorkout($this, '2026-12-08 10:00', [[50, 10]]);           // two weeks ago
    finishWorkout($this, '2026-12-15 10:00', [[60, 10]], 1800);     // last week
    finishWorkout($this, '2026-12-21 10:00', [[60, 10], [20, 10, 'warmup']]); // Monday this week
    finishWorkout($this, '2026-12-23 07:00', [[70, 5]], 2400);       // today

    expect($this->stats->totals($this->user))->toBe(['workouts' => 4, 'minutes' => 190, 'volume' => 2050.0]);

    $week = $this->stats->week($this->user);
    expect(collect($week['days'])->where('trained', true)->pluck('date')->all())->toBe(['2026-12-21', '2026-12-23'])
        ->and($week['today_minutes'])->toBe(40)
        ->and($week['week_minutes'])->toBe(100)
        ->and($week['streak_weeks'])->toBe(3)
        ->and($week['count'])->toBe(2);

    $calendar = $this->stats->calendar($this->user, Carbon::parse('2026-12-01'));
    expect(array_keys($calendar))->toBe(['2026-12-08', '2026-12-15', '2026-12-21', '2026-12-23']);
});

it('counts muscle sets (secondary = half) excluding warm-ups and old workouts', function () {
    finishWorkout($this, '2026-11-01 10:00', [[60, 10]]);
    finishWorkout($this, '2026-12-22 10:00', [[60, 10], [60, 10], [20, 10, 'warmup']]);

    expect($this->stats->muscleSets($this->user, 7))->toBe(['chest' => 2.0, 'triceps' => 1.0])
        ->and($this->stats->muscleIntensity($this->user, 7)['chest'])->toBe(0.2);
});

it('invalidates the cache when a workout finishes', function () {
    expect($this->stats->totals($this->user)['workouts'])->toBe(0);
    finishWorkout($this, '2026-12-22 10:00', [[60, 10]]);
    expect($this->stats->totals($this->user)['workouts'])->toBe(1);
});

it('builds exercise history and body weight series', function () {
    finishWorkout($this, '2026-12-15 10:00', [[60, 10]]);
    finishWorkout($this, '2026-12-22 10:00', [[70, 8], [20, 10, 'warmup']]);
    BodyMeasurement::factory()->for($this->user)->create(['measured_on' => '2026-12-01', 'weight_kg' => 81]);

    $history = $this->stats->exerciseHistory($this->bench, $this->user);
    expect(collect($history['sessions'])->pluck('e1rm')->all())->toBe([88.5, 80.0])
        ->and($history['sessions'][0]['volume'])->toBe(560.0)
        ->and(collect($history['records'])->pluck('type')->sort()->values()->all())->toBe(['e1rm', 'max_reps', 'max_weight', 'set_volume'])
        ->and($this->stats->bodyWeight($this->user)[0])->toBe(['date' => '2026-12-01', 'weight' => 81.0, 'bmi' => 25.0]);
});

it('renders the report page with data', function () {
    finishWorkout($this, '2026-12-22 10:00', [[60, 10]]);
    $this->actingAs($this->user)->get('/report')->assertOk()->assertSee($this->bench->name);
    $this->get('/report?month=2026-11')->assertOk();
    $this->get('/report?month=garbage')->assertOk();
});

it('records body weight in the user unit', function () {
    $this->user->profile->update(['weight_unit' => 'lbs']);
    $this->actingAs($this->user)->post('/body-measurements', ['weight' => 176.4, 'unit' => 'lbs'])->assertRedirect();

    expect($this->user->bodyMeasurements()->value('weight_kg'))->toBe(80.0)
        ->and($this->user->profile->fresh()->weight_kg)->toBe(80.0);
});

it('buckets the calendar by the user\'s timezone', function () {
    finishWorkout($this, '2026-12-23 03:00:00', [[60, 10]]);
    $month = Carbon::parse('2026-12-01');
    expect(array_keys($this->stats->calendar($this->user->fresh(), $month)))->toBe(['2026-12-23']);

    $this->user->profile->update(['timezone' => 'America/New_York']);
    expect(array_keys($this->stats->calendar($this->user->fresh(), $month)))->toBe(['2026-12-22']);
});

it('does not overflow the report month on the 31st', function () {
    Carbon::setTestNow('2026-12-31 10:00:00');
    $this->actingAs($this->user)->get('/report?month=2026-02')->assertOk()->assertSee('February 2026');
});
