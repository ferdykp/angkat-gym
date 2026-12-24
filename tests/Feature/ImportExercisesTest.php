<?php

use App\Console\Commands\ImportExercises;
use App\Enums\TrackingType;
use App\Models\Exercise;
use Database\Seeders\MuscleSeeder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->seed(MuscleSeeder::class);
    $this->dest = storage_path('framework/testing/exercises');
    File::deleteDirectory($this->dest);
    $this->import = fn () => $this->artisan('exercises:import', [
        '--path' => base_path('tests/fixtures/exercises.json'),
        '--images' => base_path('tests/fixtures/images'),
        '--dest' => $this->dest,
    ])->assertSuccessful();
});

afterEach(fn () => File::deleteDirectory($this->dest));

it('imports exercises with display name, tracking type, muscles and images', function () {
    ($this->import)();

    $bench = Exercise::where('source_id', 'Barbell_Bench_Press')->first();
    expect($bench->name)->toBe('Bench Press · Barbell')
        ->and($bench->user_id)->toBeNull()
        ->and($bench->tracking_type)->toBe(TrackingType::WeightReps)
        ->and($bench->primaryMuscles->pluck('slug')->all())->toBe(['chest'])
        ->and($bench->muscles)->toHaveCount(3)
        ->and(File::exists($this->dest.'/'.$bench->images[0]))->toBeTrue()
        ->and(File::exists($this->dest.'/Barbell_Bench_Press/0.thumb.webp'))->toBeTrue()
        ->and($bench->thumbnailUrl())->toEndWith('exercise-images/Barbell_Bench_Press/0.thumb.webp')
        ->and($bench->imageUrls()[0])->toEndWith('exercise-images/Barbell_Bench_Press/0.webp');
    expect(getimagesize($this->dest.'/Barbell_Bench_Press/0.thumb.webp')[0])->toBe(200);

    expect(Exercise::where('source_id', 'Plank')->value('tracking_type'))->toBe(TrackingType::Duration)
        ->and(Exercise::where('source_id', 'Pushups')->first())
        ->name->toBe('Pushups · Bodyweight')
        ->tracking_type->toBe(TrackingType::BodyweightReps);
});

it('is idempotent', function () {
    ($this->import)();
    ($this->import)();

    // Re-running adds thumbnails that older imports did not create.
    File::delete($this->dest.'/Barbell_Bench_Press/0.thumb.webp');
    ($this->import)();
    expect(File::exists($this->dest.'/Barbell_Bench_Press/0.thumb.webp'))->toBeTrue();

    expect(Exercise::count())->toBe(3)
        ->and(Exercise::where('source_id', 'Pushups')->first()->muscles)->toHaveCount(2);
});

it('tracks distance for cardio that covers ground and only time for in-place moves', function () {
    expect(ImportExercises::trackingType(['category' => 'cardio', 'name' => 'Running, Treadmill'], null))->toBe(TrackingType::DistanceDuration)
        ->and(ImportExercises::trackingType(['category' => 'cardio', 'name' => 'Jumping Jacks'], null))->toBe(TrackingType::Duration)
        ->and(ImportExercises::trackingType(['category' => 'stretching', 'name' => 'Hamstring Stretch'], null))->toBe(TrackingType::Duration);
});
