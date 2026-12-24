<?php

use App\Enums\PrType;
use App\Enums\TrackingType;
use App\Enums\WorkoutStatus;
use App\Models\Exercise;
use App\Models\PersonalRecord;
use App\Models\Routine;
use App\Models\RoutineItem;
use App\Models\User;
use App\Models\Workout;
use App\Support\Units;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = onboardedUser();
    $this->bench = Exercise::factory()->create();
});

function set(float $weight, int $reps, bool $done = true, string $type = 'normal'): array
{
    return ['set_type' => $type, 'weight_kg' => $weight, 'reps' => $reps, 'duration_seconds' => null, 'is_completed' => $done, 'completed_at' => $done ? now()->toIso8601String() : null];
}

function payload(Exercise $exercise, array $sets, string $status = 'active'): array
{
    return [
        'name' => 'Push', 'routine_id' => null, 'status' => $status, 'started_at' => now()->subHour()->toIso8601String(),
        'finished_at' => $status === 'finished' ? now()->toIso8601String() : null, 'elapsed_seconds' => 3600,
        'exercises' => [['exercise_id' => $exercise->id, 'rest_seconds' => 90, 'note' => 'seat 4', 'sets' => $sets]],
    ];
}

it('starts a workout from a routine, prefilled from the last session', function () {
    $routine = Routine::factory()->for($this->user)->create(['name' => 'Push']);
    $routine->items()->create(['exercise_id' => $this->bench->id, 'target_sets' => 3, 'target_reps' => 8, 'target_weight_kg' => 50, 'rest_seconds' => 120]);

    $this->actingAs($this->user);
    $this->putJson('/workouts/'.Str::uuid().'/sync', payload($this->bench, [set(60, 10), set(62.5, 8)], 'finished'))->assertOk();

    $uuid = (string) Str::uuid();
    $state = $this->postJson('/workouts', ['client_uuid' => $uuid, 'routine_id' => $routine->id])->assertCreated()->json();

    expect($state['name'])->toBe('Push')
        ->and($state['exercises'][0]['rest_seconds'])->toBe(120)
        ->and(collect($state['exercises'][0]['sets'])->map(fn ($s) => [$s['weight_kg'], $s['reps']])->all())->toEqual([[60, 10], [62.5, 8], [62.5, 8]])
        ->and($state['exercises'][0]['previous'])->toHaveCount(2);

    // Posting the same uuid again returns the same workout.
    $this->postJson('/workouts', ['client_uuid' => $uuid, 'routine_id' => $routine->id])->assertOk();
    expect(Workout::where('status', 'active')->count())->toBe(1);
});

it('falls back to routine targets when there is no history', function () {
    $routine = Routine::factory()->for($this->user)->create();
    $routine->items()->create(['exercise_id' => $this->bench->id, 'target_sets' => 2, 'target_reps' => 8, 'target_weight_kg' => 50, 'rest_seconds' => 90]);

    $state = $this->actingAs($this->user)->postJson('/workouts', ['client_uuid' => (string) Str::uuid(), 'routine_id' => $routine->id])->json();

    expect(collect($state['exercises'][0]['sets'])->pluck('weight_kg')->all())->toEqual([50, 50]);
});

it('syncs idempotently', function () {
    $uuid = (string) Str::uuid();
    $body = payload($this->bench, [set(60, 10), set(60, 8, false)]);

    $this->actingAs($this->user);
    $this->putJson("/workouts/{$uuid}/sync", $body)->assertOk();
    $this->putJson("/workouts/{$uuid}/sync", $body)->assertOk();

    $workout = Workout::where('client_uuid', $uuid)->sole();
    expect($workout->sets)->toHaveCount(2)
        ->and($workout->meta['exercises'][0]['note'])->toBe('seat 4')
        ->and($workout->status)->toBe(WorkoutStatus::Active);
});

it('finishes: drops unchecked sets, computes volume without warm-ups, ignores later syncs', function () {
    $uuid = (string) Str::uuid();
    $this->actingAs($this->user);

    $this->putJson("/workouts/{$uuid}/sync", payload($this->bench, [set(20, 10, true, 'warmup'), set(60, 10), set(70, 5), set(80, 5, false)], 'finished'))
        ->assertOk()->assertJsonPath('status', 'finished');

    $workout = Workout::where('client_uuid', $uuid)->sole();
    expect($workout->total_volume_kg)->toBe(950.0) // 600 + 350
        ->and($workout->total_sets)->toBe(2)
        ->and($workout->sets)->toHaveCount(3)
        ->and($workout->duration_seconds)->toBe(3600);

    // A stale sync after finishing must not change anything.
    $this->putJson("/workouts/{$uuid}/sync", payload($this->bench, [set(1, 1)]))->assertOk();
    expect($workout->fresh()->sets)->toHaveCount(3)->and($workout->fresh()->status)->toBe(WorkoutStatus::Finished);
});

it('detects every PR type and only improvements', function () {
    $this->actingAs($this->user);
    $this->putJson('/workouts/'.Str::uuid().'/sync', payload($this->bench, [set(100, 5), set(60, 15)], 'finished'));

    $records = PersonalRecord::all()->keyBy(fn ($r) => $r->type->value);
    expect($records[PrType::MaxWeight->value]->value)->toBe(100.0)
        ->and($records[PrType::E1rm->value]->value)->toBe(116.5)        // 100 * (1 + 5/30) = 116.67, rounded to 0.5
        ->and($records[PrType::SetVolume->value]->value)->toBe(900.0)   // 60 * 15
        ->and($records[PrType::MaxReps->value]->value)->toBe(15.0);

    // Second workout: 110 x 2 (e1rm 117.5) beats weight and e1rm only.
    $uuid = (string) Str::uuid();
    $this->putJson("/workouts/{$uuid}/sync", payload($this->bench, [set(110, 2)], 'finished'));
    $new = Workout::where('client_uuid', $uuid)->sole()->personalRecords->pluck('type')->map->value->sort()->values()->all();

    expect($new)->toBe(['e1rm', 'max_weight'])
        ->and(PersonalRecord::count())->toBe(4);
});

it('rejects another user\'s workout uuid', function () {
    $other = Workout::factory()->for(User::factory()->create())->create();

    $this->actingAs($this->user)->putJson("/workouts/{$other->client_uuid}/sync", payload($this->bench, []))->assertForbidden();
});

it('skips exercises the user cannot see instead of losing the workout', function () {
    $foreign = Exercise::factory()->custom(User::factory()->create())->create();
    $body = payload($this->bench, [set(60, 10)]);
    $body['exercises'][] = ['exercise_id' => $foreign->id, 'sets' => [set(999, 1)]];
    $uuid = (string) Str::uuid();

    $this->actingAs($this->user)->putJson("/workouts/{$uuid}/sync", $body)->assertOk();

    $workout = Workout::where('client_uuid', $uuid)->sole();
    expect($workout->sets->pluck('exercise_id')->unique()->all())->toBe([$this->bench->id])
        ->and($workout->meta['exercises'])->toHaveCount(1);
});

it('caps a timer left running for days at 24 hours', function () {
    $body = payload($this->bench, [set(60, 10)], 'finished');
    $body['elapsed_seconds'] = 200000;
    $uuid = (string) Str::uuid();

    $this->actingAs($this->user)->putJson("/workouts/{$uuid}/sync", $body)->assertOk();

    expect(Workout::where('client_uuid', $uuid)->value('duration_seconds'))->toBe(86400);
});

it('archives a deleted custom exercise that has history instead of cascading it away', function () {
    $mine = Exercise::factory()->custom($this->user)->create();
    $routine = Routine::factory()->for($this->user)->create();
    RoutineItem::factory()->for($routine)->create(['exercise_id' => $mine->id]);
    $body = payload($this->bench, [set(60, 10)], 'finished');
    $body['exercises'][] = ['exercise_id' => $mine->id, 'sets' => [set(100, 10)]];
    $uuid = (string) Str::uuid();

    $this->actingAs($this->user)->putJson("/workouts/{$uuid}/sync", $body);
    $this->delete("/exercises/{$mine->id}")->assertRedirect('/exercises');

    $workout = Workout::where('client_uuid', $uuid)->sole();
    expect($workout->total_volume_kg)->toBe(1600.0)
        ->and($workout->sets()->where('exercise_id', $mine->id)->count())->toBe(1)
        ->and(PersonalRecord::where('exercise_id', $mine->id)->exists())->toBeTrue()
        ->and($mine->fresh()->archived_at)->not->toBeNull()
        ->and(RoutineItem::where('exercise_id', $mine->id)->exists())->toBeFalse();
    $this->getJson('/api/exercises?source=custom')->assertJsonCount(0, 'items');
});

it('quits idempotently and rebuilds records when deleting a finished workout', function () {
    $this->actingAs($this->user);
    $first = (string) Str::uuid();
    $second = (string) Str::uuid();
    $this->putJson("/workouts/{$first}/sync", payload($this->bench, [set(100, 5)], 'finished'));
    $this->putJson("/workouts/{$second}/sync", payload($this->bench, [set(120, 5)], 'finished'));

    $this->deleteJson("/workouts/{$second}")->assertNoContent();
    $this->deleteJson("/workouts/{$second}")->assertNoContent();

    expect(PersonalRecord::where('type', 'max_weight')->value('value'))->toBe(100.0);
});

it('renders the session shell, state and summary', function () {
    $this->actingAs($this->user);
    $uuid = (string) Str::uuid();
    $this->putJson("/workouts/{$uuid}/sync", payload($this->bench, [set(60, 10)], 'finished'));

    $this->get('/session?id='.$uuid)->assertOk();
    $this->getJson("/api/workouts/{$uuid}")->assertOk()->assertJsonPath('status', 'finished');
    $this->get("/workouts/{$uuid}?done=1")->assertOk()->assertSee('Great work!');
    $this->post('/profile/guide-seen')->assertNoContent();
    expect($this->user->profile->fresh()->has_seen_workout_guide)->toBeTrue();
});

it('raises the weight one step when every set hit the target last time, and exposes records', function () {
    $routine = Routine::factory()->for($this->user)->create(['name' => 'Push']);
    $routine->items()->create(['exercise_id' => $this->bench->id, 'target_sets' => 2, 'target_reps' => 8, 'rest_seconds' => 90]);
    $this->actingAs($this->user);

    // Last session: both sets reached 8 reps at 60 kg (barbell -> +2.5 kg).
    $this->putJson('/workouts/'.Str::uuid().'/sync', payload($this->bench, [set(60, 8), set(60, 9)], 'finished'));
    $state = $this->postJson('/workouts', ['client_uuid' => (string) Str::uuid(), 'routine_id' => $routine->id])->json('exercises.0');

    expect($state['progression'])->toEqual(2.5)
        ->and(collect($state['sets'])->map(fn ($s) => [$s['weight_kg'], $s['reps']])->all())->toEqual([[62.5, 8], [62.5, 8]])
        ->and($state['best'])->toEqual(['weight' => 60, 'e1rm' => 78, 'duration' => 0, 'distance' => 0]);
});

it('keeps the weight when a set missed the target reps', function () {
    $routine = Routine::factory()->for($this->user)->create();
    $routine->items()->create(['exercise_id' => $this->bench->id, 'target_sets' => 2, 'target_reps' => 8, 'rest_seconds' => 90]);
    $this->actingAs($this->user);

    $this->putJson('/workouts/'.Str::uuid().'/sync', payload($this->bench, [set(60, 8), set(60, 6)], 'finished'));
    $state = $this->postJson('/workouts', ['client_uuid' => (string) Str::uuid(), 'routine_id' => $routine->id])->json('exercises.0');

    expect($state['progression'])->toBeNull()
        ->and(collect($state['sets'])->pluck('weight_kg')->all())->toEqual([60, 60]);
});

it('compares the summary with the previous session of the same routine', function () {
    $routine = Routine::factory()->for($this->user)->create();
    $this->actingAs($this->user);
    foreach ([[50, 10], [60, 10]] as $i => [$w, $r]) {
        $body = payload($this->bench, [set($w, $r)], 'finished');
        $body['routine_id'] = $routine->id;
        $body['finished_at'] = now()->addMinutes($i)->toIso8601String();
        $this->putJson('/workouts/'.($uuid = (string) Str::uuid()).'/sync', $body);
    }

    $this->get("/workouts/{$uuid}")->assertOk()->assertSee('Compared with the previous session')->assertSee('+20%');
});

it('deletes workouts without DISTINCT + ORDER BY queries (rejected by MySQL)', function () {
    $this->actingAs($this->user);
    $uuid = (string) Str::uuid();
    $this->putJson("/workouts/{$uuid}/sync", payload($this->bench, [set(60, 10)]));

    $queries = [];
    DB::listen(function ($q) use (&$queries) {
        $queries[] = strtolower($q->sql);
    });
    $this->deleteJson("/workouts/{$uuid}")->assertNoContent();

    expect(collect($queries)->filter(fn ($sql) => str_contains($sql, 'distinct') && str_contains($sql, 'order by'))->all())->toBe([])
        ->and(Workout::where('client_uuid', $uuid)->exists())->toBeFalse();
});

it('ignores sets above 12 reps for the e1RM record', function () {
    $this->actingAs($this->user)->putJson('/workouts/'.Str::uuid().'/sync', payload($this->bench, [set(40, 30), set(50, 5)], 'finished'))->assertOk();

    $e1rm = PersonalRecord::where('exercise_id', $this->bench->id)->where('type', PrType::E1rm)->sole();
    expect((float) $e1rm->value)->toBe(58.5)->and((int) $e1rm->reps)->toBe(5);
});

it('logs cardio distance and time with records for both and no volume', function () {
    $run = Exercise::factory()->create(['tracking_type' => TrackingType::DistanceDuration]);
    $uuid = (string) Str::uuid();
    $set = ['set_type' => 'normal', 'weight_kg' => null, 'reps' => null, 'duration_seconds' => 1800, 'distance_m' => 5000, 'is_completed' => true];
    $this->actingAs($this->user)->putJson("/workouts/{$uuid}/sync", payload($run, [$set], 'finished'))->assertOk();

    $records = PersonalRecord::where('exercise_id', $run->id)->get()->mapWithKeys(fn ($r) => [$r->type->value => (float) $r->value]);
    expect((float) Workout::where('client_uuid', $uuid)->value('total_volume_kg'))->toBe(0.0)
        ->and($records->all())->toEqual(['max_duration' => 1800.0, 'max_distance' => 5000.0]);
    expect($this->getJson("/api/workouts/{$uuid}")->json('exercises.0.sets.0.distance_m'))->toBe(5000);
});

it('accepts assisted (negative) weight on bodyweight sets without volume or weight records', function () {
    $pullup = Exercise::factory()->create(['tracking_type' => TrackingType::BodyweightReps]);
    $uuid = (string) Str::uuid();
    $this->actingAs($this->user)->putJson("/workouts/{$uuid}/sync", payload($pullup, [set(-20, 8)], 'finished'))->assertOk();

    $workout = Workout::where('client_uuid', $uuid)->sole();
    expect((float) $workout->total_volume_kg)->toBe(0.0)
        ->and((float) $workout->sets()->value('weight_kg'))->toBe(-20.0)
        ->and(PersonalRecord::where('exercise_id', $pullup->id)->get()->map(fn ($r) => $r->type->value)->all())->toBe(['max_reps']);
});

it('formats timed sets and targets as m:ss and distance', function () {
    app()->setLocale('en');
    expect(Units::duration(45))->toBe('0:45')
        ->and(Units::duration(900))->toBe('15:00')
        ->and(Units::duration(3900))->toBe('1:05:00')
        ->and(Units::set(TrackingType::DistanceDuration, null, null, 1800, 5000))->toBe('5 km · 30:00')
        ->and(Units::set(TrackingType::Duration, null, null, 90))->toBe('1:30')
        ->and(PrType::MaxDistance->format(2500))->toBe('2.5 km')
        ->and((new RoutineItem(['target_sets' => 1, 'target_seconds' => 1200, 'target_distance_m' => 3000]))->summary())->toBe('1 × 3 km · 20:00');
});
