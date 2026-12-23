<?php

use App\Enums\Equipment;
use App\Models\Exercise;
use App\Models\Muscle;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutSet;
use Database\Seeders\MuscleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(MuscleSeeder::class);
    $this->user = onboardedUser();
    $chest = Muscle::where('slug', 'chest')->first();
    $back = Muscle::where('slug', 'lats')->first();

    Exercise::factory()->create(['name' => 'Bench Press · Barbell', 'equipment' => Equipment::Barbell])->muscles()->attach($chest, ['role' => 'primary']);
    Exercise::factory()->create(['name' => 'Bench Press · Dumbbell', 'equipment' => Equipment::Dumbbell])->muscles()->attach($chest, ['role' => 'primary']);
    Exercise::factory()->create(['name' => 'Pullups · Bodyweight', 'equipment' => Equipment::Bodyweight, 'mechanic' => 'compound'])->muscles()->attach($back, ['role' => 'primary']);
    Exercise::factory()->custom($this->user)->create(['name' => 'My Landmine Press', 'mechanic' => 'isolation']);
    Exercise::factory()->custom(User::factory()->create())->create(['name' => 'Someone Else Press']);
});

it('searches by every word of the name', function () {
    $this->actingAs($this->user)->getJson('/api/exercises?q=bench%20dumb')
        ->assertOk()->assertJsonPath('count', 1)->assertJsonPath('items.0.name', 'Bench Press · Dumbbell');
});

it('filters by muscle, equipment, mechanic and source, and never leaks other users\' exercises', function (array $query, array $names) {
    $res = $this->actingAs($this->user)->getJson('/api/exercises?'.http_build_query($query))->assertOk();

    expect(collect($res->json('items'))->pluck('name')->all())->toBe($names)
        ->and($res->json('count'))->toBe(count($names));
})->with([
    'all' => [[], ['Bench Press · Barbell', 'Bench Press · Dumbbell', 'My Landmine Press', 'Pullups · Bodyweight']],
    'muscle' => [['muscle' => 'chest'], ['Bench Press · Barbell', 'Bench Press · Dumbbell']],
    'equipment' => [['equipment' => 'bodyweight'], ['Pullups · Bodyweight']],
    'mechanic' => [['mechanic' => 'isolation'], ['My Landmine Press']],
    'custom' => [['source' => 'custom'], ['My Landmine Press']],
    'builtin + text' => [['source' => 'builtin', 'q' => 'press'], ['Bench Press · Barbell', 'Bench Press · Dumbbell']],
]);

it('creates, updates and deletes a custom exercise with photo', function () {
    Storage::fake('public');
    $chest = Muscle::where('slug', 'chest')->value('id');
    $triceps = Muscle::where('slug', 'triceps')->value('id');

    $this->actingAs($this->user)->post('/exercises', [
        'name' => 'Floor Press',
        'equipment' => 'dumbbell',
        'tracking_type' => 'weight_reps',
        'primary_muscles' => [$chest],
        'secondary_muscles' => [$triceps],
        'instructions' => "Lie on the floor.\nPress.",
        'photo' => UploadedFile::fake()->image('p.jpg', 3000, 2000),
        'user_id' => 999, // must be ignored
    ])->assertRedirect();

    $exercise = Exercise::where('name', 'Floor Press')->first();
    expect($exercise->user_id)->toBe($this->user->id)
        ->and($exercise->instructions)->toBe(['Lie on the floor.', 'Press.'])
        ->and($exercise->muscles()->wherePivot('role', 'secondary')->pluck('slug')->all())->toBe(['triceps']);
    // Big phone photos are shrunk to WebP with a thumbnail for lists.
    expect($exercise->photo_path)->toEndWith('.webp')
        ->and(getimagesize(Storage::disk('public')->path($exercise->photo_path))[0])->toBe(960)
        ->and($exercise->thumbnailUrl())->toEndWith('.thumb.webp');
    $thumb = str_replace('.webp', '.thumb.webp', $exercise->photo_path);
    Storage::disk('public')->assertExists($thumb);

    $this->put("/exercises/{$exercise->id}", [
        'name' => 'Floor Press · DB', 'tracking_type' => 'weight_reps', 'primary_muscles' => [$chest], 'remove_photo' => 1,
    ])->assertRedirect();
    expect($exercise->fresh())->name->toBe('Floor Press · DB')->photo_path->toBeNull();
    Storage::disk('public')->assertMissing($thumb);

    $this->delete("/exercises/{$exercise->id}")->assertRedirect('/exercises');
    expect(Exercise::find($exercise->id))->toBeNull();
});

it('validates custom exercises', function () {
    $this->actingAs($this->user)->post('/exercises', ['name' => '', 'tracking_type' => 'nope'])
        ->assertSessionHasErrors(['name', 'tracking_type', 'primary_muscles']);
});

it('forbids editing built-in exercises and hides other users\' custom ones', function () {
    $builtin = Exercise::whereNull('user_id')->first();
    $foreign = Exercise::withoutGlobalScopes()->where('name', 'Someone Else Press')->first();

    $this->actingAs($this->user);
    $this->get("/exercises/{$builtin->id}/edit")->assertForbidden();
    $this->delete("/exercises/{$builtin->id}")->assertForbidden();
    $this->get("/exercises/{$foreign->id}")->assertNotFound();
});

it('renders list, detail and form pages', function () {
    $this->actingAs($this->user);
    $this->get('/exercises')->assertOk();
    $this->get('/exercises/create')->assertOk();
    $this->get('/exercises/'.Exercise::first()->id)->assertOk()->assertSee('Bench Press · Barbell');
});

it('returns recently used exercises only for unfiltered searches', function () {
    $bench = Exercise::where('name', 'Bench Press · Barbell')->first();
    WorkoutSet::factory()->for(Workout::factory()->for($this->user))->create(['exercise_id' => $bench->id]);

    $this->actingAs($this->user);
    expect($this->getJson('/api/exercises')->json('recent.0.name'))->toBe('Bench Press · Barbell')
        ->and($this->getJson('/api/exercises?q=pull')->json('recent'))->toBe([]);
});
