<?php

use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;

beforeEach(function () {
    $this->user = onboardedUser();
    [$this->a, $this->b] = Exercise::factory()->count(2)->create();
});

function items(...$exercises): array
{
    return collect($exercises)->map(fn ($e, $i) => [
        'exercise_id' => $e->id, 'target_sets' => 3 + $i, 'target_reps' => 10, 'target_weight_kg' => 40, 'rest_seconds' => 90, 'superset_group' => null,
    ])->all();
}

it('creates a routine with ordered items', function () {
    $res = $this->actingAs($this->user)->postJson('/routines', ['name' => 'Push Day', 'items' => items($this->a, $this->b)])
        ->assertCreated();

    $routine = Routine::find($res->json('id'));
    expect($routine)->user_id->toBe($this->user->id)->source->value->toBe('custom')
        ->and($routine->items->pluck('exercise_id')->all())->toBe([$this->a->id, $this->b->id])
        ->and($routine->items->pluck('sort_order')->all())->toBe([0, 1]);
});

it('updates name, order, targets and supersets', function () {
    $routine = Routine::factory()->for($this->user)->create();
    $items = items($this->b, $this->a);
    $items[0]['superset_group'] = 1;
    $items[1]['superset_group'] = 1;
    $items[1]['target_reps'] = null;
    $items[1]['target_seconds'] = 45;

    $this->actingAs($this->user)->putJson("/routines/{$routine->id}", ['name' => 'Renamed', 'items' => $items])->assertOk();

    $routine->refresh()->load('items');
    expect($routine->name)->toBe('Renamed')
        ->and($routine->items->pluck('exercise_id')->all())->toBe([$this->b->id, $this->a->id])
        ->and($routine->items->pluck('superset_group')->all())->toBe([1, 1])
        ->and($routine->items[1])->target_reps->toBeNull()->target_seconds->toBe(45);
});

it('rejects exercises the user cannot see', function () {
    $foreign = Exercise::factory()->custom(User::factory()->create())->create();

    $this->actingAs($this->user)->postJson('/routines', ['name' => 'X', 'items' => items($foreign)])
        ->assertJsonValidationErrors('items.0.exercise_id');
});

it('duplicates and deletes routines', function () {
    $routine = Routine::factory()->for($this->user)->create(['name' => 'Legs']);
    $routine->items()->create(items($this->a)[0]);

    $this->actingAs($this->user)->post("/routines/{$routine->id}/duplicate")->assertRedirect('/custom');
    $copy = Routine::where('id', '!=', $routine->id)->first();
    expect($copy->name)->toContain('Legs')->and($copy->items)->toHaveCount(1);

    $this->delete("/routines/{$routine->id}")->assertRedirect('/custom');
    expect(Routine::count())->toBe(1);
});

it('hides other users\' routines', function () {
    $foreign = Routine::factory()->create();

    $this->actingAs($this->user);
    $this->get("/routines/{$foreign->id}")->assertNotFound();
    $this->putJson("/routines/{$foreign->id}", ['name' => 'x', 'items' => []])->assertNotFound();
    $this->delete("/routines/{$foreign->id}")->assertNotFound();
});

it('renders list, builder and detail pages', function () {
    $routine = Routine::factory()->for($this->user)->create();
    $routine->items()->create(items($this->a)[0]);

    $this->actingAs($this->user);
    $this->get('/custom')->assertOk()->assertSee($routine->name);
    $this->get('/routines/create')->assertOk()->assertSee('Latihan Baru 2');
    $this->get("/routines/{$routine->id}/edit")->assertOk();
    $this->get("/routines/{$routine->id}")->assertOk()->assertSee($this->a->name);
});
