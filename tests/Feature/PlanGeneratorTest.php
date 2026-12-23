<?php

use App\Enums\EquipmentLevel;
use App\Enums\Goal;
use App\Enums\RoutineSource;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\UserProfile;
use App\Services\PlanGenerator;
use Database\Seeders\MuscleSeeder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->seed(MuscleSeeder::class);
    $dest = storage_path('framework/testing/plan-images');
    // Real catalog, no image processing.
    $this->artisan('exercises:import', ['--images' => '/nonexistent', '--dest' => $dest])->assertSuccessful();
    File::deleteDirectory($dest);
    $this->plans = app(PlanGenerator::class);
});

it('builds a valid plan for every goal × equipment combination', function () {
    $allowed = PlanGenerator::EQUIPMENT;
    $exercises = Exercise::all()->keyBy('id');

    foreach (Goal::cases() as $goal) {
        foreach (EquipmentLevel::cases() as $equipment) {
            foreach ([['beginner', 3, 30], ['intermediate', 4, 60], ['advanced', 6, 90]] as [$experience, $days, $minutes]) {
                $profile = UserProfile::factory()->make([
                    'user_id' => 1, 'goal' => $goal, 'equipment_level' => $equipment, 'experience' => $experience,
                    'days_per_week' => $days, 'session_minutes' => $minutes, 'focus_areas' => ['arms'],
                ]);
                $plan = $this->plans->build($profile);
                $label = "{$goal->value}/{$equipment->value}/{$experience}";

                expect($plan)->toHaveCount($days, $label);
                foreach ($plan as $day) {
                    $ex = collect($day['items'])->map(fn ($i) => $exercises[$i['exercise_id']]);
                    $max = min(PlanGenerator::MINUTES_TO_EXERCISES[$minutes], $experience === 'beginner' ? 5 : 99);

                    expect(count($day['items']))->toBeGreaterThanOrEqual(3, $label)->toBeLessThanOrEqual($max, $label)
                        ->and($ex->pluck('id')->unique()->count())->toBe($ex->count(), "duplicates in {$label}")
                        ->and($ex->every(fn ($e) => in_array($e->equipment->value, $allowed[$equipment->value])))->toBeTrue("equipment {$label}");

                    // Compound before isolation (slot mechanic; check the first item is a compound pick).
                    expect($ex->first()->mechanic)->toBe('compound', $label);

                    $prescribed = PlanGenerator::PRESCRIPTION[$goal->value][0][0] - ($experience === 'beginner' ? 1 : 0);
                    expect($day['items'][0]['target_sets'])->toBe(max(2, $prescribed), $label);
                }
            }
        }
    }
});

it('derives starting weights from 1RM with Epley and leaves beginners empty', function () {
    $profile = UserProfile::factory()->make(['user_id' => 1, 'goal' => Goal::GetStronger, 'bench_1rm' => 100, 'days_per_week' => 4]);
    $bench = Exercise::where('source_id', 'Barbell_Bench_Press_-_Medium_Grip')->value('id');

    $item = collect($this->plans->build($profile))->flatMap(fn ($d) => $d['items'])->firstWhere('exercise_id', $bench);
    // 100 / (1 + 5/30) * 0.9 = 77.1 -> 77.5
    expect($item)->not->toBeNull()->and($item['target_weight_kg'])->toBe(77.5)->and($item['target_reps'])->toBe(5);

    $beginner = UserProfile::factory()->make(['user_id' => 1, 'bench_1rm' => null, 'squat_1rm' => null, 'deadlift_1rm' => null]);
    expect(collect($this->plans->build($beginner))->flatMap(fn ($d) => $d['items'])->pluck('target_weight_kg')->filter()->all())->toBe([]);
});

it('is deterministic and respects limitations', function () {
    $profile = UserProfile::factory()->make(['user_id' => 7, 'limitations' => ['knee', 'lower_back']]);

    $a = $this->plans->build($profile);
    expect($this->plans->build($profile))->toBe($a);

    $names = Exercise::whereIn('id', collect($a)->flatMap(fn ($d) => $d['items'])->pluck('exercise_id'))->pluck('name');
    expect($names->filter(fn ($n) => preg_match('/lunge|deadlift|step up/i', $n))->all())->toBe([]);
});

it('stores the plan and archives the previous one', function () {
    $profile = UserProfile::factory()->create(['days_per_week' => 3]);

    $this->plans->generate($profile);
    $this->plans->generate($profile);

    $plans = Routine::withoutGlobalScopes()->where('source', RoutineSource::Plan);
    expect((clone $plans)->whereNull('archived_at')->count())->toBe(3)
        ->and((clone $plans)->whereNotNull('archived_at')->count())->toBe(3)
        ->and((clone $plans)->whereNull('archived_at')->orderBy('day_index')->pluck('day_index')->all())->toBe([0, 1, 2]);
});

it('uses full-body days when the user focuses on the whole body', function () {
    $profile = UserProfile::factory()->make(['user_id' => 1, 'experience' => 'intermediate', 'days_per_week' => 3, 'focus_areas' => ['full']]);
    expect(collect($this->plans->build($profile))->pluck('template')->all())->toBe(['full_a', 'full_b', 'full_c']);

    $profile->focus_areas = ['chest'];
    expect(collect($this->plans->build($profile))->pluck('template')->all())->toBe(['push', 'pull', 'legs']);
});
