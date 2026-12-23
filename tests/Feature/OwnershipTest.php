<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;
use App\Models\Workout;

it('scopes user data to its owner', function () {
    [$me, $other] = User::factory()->count(2)->create();
    Routine::factory()->for($me)->create(['name' => 'Mine']);
    Routine::factory()->for($other)->create(['name' => 'Theirs']);
    Workout::factory()->for($other)->create();

    $this->actingAs($me);

    expect(Routine::pluck('name')->all())->toBe(['Mine'])
        ->and(Workout::count())->toBe(0);
});

it('shows built-in exercises to everyone and custom ones only to the owner', function () {
    [$me, $other] = User::factory()->count(2)->create();
    Exercise::factory()->create(['name' => 'Built-in']);
    Exercise::factory()->custom($me)->create(['name' => 'My custom']);
    Exercise::factory()->custom($other)->create(['name' => 'Their custom']);

    $this->actingAs($me);

    expect(Exercise::orderBy('name')->pluck('name')->all())->toBe(['Built-in', 'My custom']);
});

it('stamps the logged-in user on create and ignores a forged user_id', function () {
    [$me, $other] = User::factory()->count(2)->create();
    $this->actingAs($me);

    $routine = Routine::create(['name' => 'X', 'source' => 'custom', 'user_id' => $other->id]);

    expect($routine->user_id)->toBe($me->id);
});
