<?php

namespace App\Services;

use App\Enums\Experience;
use App\Enums\RoutineSource;
use App\Enums\TrackingType;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\UserProfile;
use App\Support\Formula;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Turns onboarding answers into a weekly plan (routines with source = plan).
 * Deterministic: the same answers always yield the same plan.
 */
class PlanGenerator
{
    /** Exercise slots: muscles for fallback search, focus group, mechanic, curated free-exercise-db ids in order of preference. */
    public const SLOTS = [
        'chest_compound' => [['chest'], 'chest', 'compound', ['Barbell_Bench_Press_-_Medium_Grip', 'Dumbbell_Bench_Press', 'Incline_Dumbbell_Press', 'Machine_Bench_Press', 'Pushups', 'Decline_Push-Up', 'Incline_Push-Up']],
        'chest_iso' => [['chest'], 'chest', 'isolation', ['Dumbbell_Flyes', 'Cable_Crossover', 'Butterfly', 'Pushups_Close_and_Wide_Hand_Positions']],
        'back_vertical' => [['lats'], 'back', 'compound', ['Pullups', 'Wide-Grip_Lat_Pulldown', 'Chin-Up']],
        'back_horizontal' => [['middle-back', 'lats'], 'back', 'compound', ['Bent_Over_Barbell_Row', 'One-Arm_Dumbbell_Row', 'Seated_Cable_Rows', 'Inverted_Row']],
        'shoulder_compound' => [['shoulders'], 'shoulders', 'compound', ['Standing_Military_Press', 'Dumbbell_Shoulder_Press', 'Seated_Dumbbell_Press', 'Arnold_Dumbbell_Press']],
        'shoulder_iso' => [['shoulders'], 'shoulders', 'isolation', ['Side_Lateral_Raise', 'Front_Dumbbell_Raise']],
        'rear_delt' => [['shoulders'], 'shoulders', 'isolation', ['Face_Pull', 'Reverse_Flyes']],
        'quad_compound' => [['quadriceps'], 'legs', 'compound', ['Barbell_Squat', 'Leg_Press', 'Goblet_Squat', 'Dumbbell_Lunges', 'Dumbbell_Step_Ups', 'Bodyweight_Squat']],
        'quad_iso' => [['quadriceps'], 'legs', 'isolation', ['Leg_Extensions', 'Dumbbell_Step_Ups', 'Bodyweight_Squat']],
        'hinge' => [['hamstrings', 'glutes', 'lower-back'], 'legs', 'compound', ['Romanian_Deadlift', 'Barbell_Deadlift', 'Stiff-Legged_Dumbbell_Deadlift', 'Barbell_Hip_Thrust', 'Butt_Lift_Bridge']],
        'hamstring_iso' => [['hamstrings'], 'legs', 'isolation', ['Lying_Leg_Curls', 'Seated_Leg_Curl', 'Glute_Ham_Raise', 'Butt_Lift_Bridge']],
        'glutes' => [['glutes'], 'glutes', 'compound', ['Barbell_Hip_Thrust', 'Barbell_Glute_Bridge', 'Dumbbell_Step_Ups', 'Butt_Lift_Bridge']],
        'biceps' => [['biceps'], 'arms', 'isolation', ['Barbell_Curl', 'Dumbbell_Bicep_Curl', 'Hammer_Curls', 'EZ-Bar_Curl', 'Concentration_Curls', 'Chin-Up']],
        'triceps' => [['triceps'], 'arms', 'isolation', ['Triceps_Pushdown_-_Rope_Attachment', 'Lying_Triceps_Press', 'Standing_Dumbbell_Triceps_Extension', 'Dips_-_Triceps_Version', 'Bench_Dips']],
        'calves' => [['calves'], 'legs', 'isolation', ['Standing_Calf_Raises', 'Calf_Raise_On_A_Dumbbell']],
        'core' => [['abdominals'], 'core', 'isolation', ['Plank', 'Hanging_Leg_Raise', 'Crunches', 'Russian_Twist', 'Air_Bike']],
        'traps' => [['traps'], 'back', 'isolation', ['Barbell_Shrug', 'Dumbbell_Shrug']],
    ];

    public const TEMPLATES = [
        'full_a' => ['quad_compound', 'chest_compound', 'back_horizontal', 'shoulder_compound', 'hinge', 'biceps', 'triceps', 'core'],
        'full_b' => ['hinge', 'chest_compound', 'back_vertical', 'quad_compound', 'shoulder_iso', 'triceps', 'biceps', 'core'],
        'full_c' => ['quad_compound', 'shoulder_compound', 'back_horizontal', 'chest_compound', 'glutes', 'rear_delt', 'core', 'calves'],
        'upper' => ['chest_compound', 'back_horizontal', 'shoulder_compound', 'back_vertical', 'chest_iso', 'shoulder_iso', 'biceps', 'triceps'],
        'lower' => ['quad_compound', 'hinge', 'glutes', 'quad_iso', 'hamstring_iso', 'calves', 'core'],
        'push' => ['chest_compound', 'shoulder_compound', 'chest_compound', 'chest_iso', 'shoulder_iso', 'triceps', 'triceps'],
        'pull' => ['back_vertical', 'back_horizontal', 'back_horizontal', 'rear_delt', 'biceps', 'biceps', 'traps'],
        'legs' => ['quad_compound', 'hinge', 'quad_compound', 'hamstring_iso', 'quad_iso', 'calves', 'core'],
    ];

    public const EQUIPMENT = [
        'gym' => ['barbell', 'dumbbell', 'cable', 'machine', 'bodyweight', 'kettlebell', 'band', 'ez_bar', 'other'],
        'dumbbell' => ['dumbbell', 'kettlebell', 'band', 'bodyweight'],
        'bodyweight' => ['bodyweight'],
    ];

    public const LIMITATIONS = [
        'knee' => '/lunge|jump|step up|step-up|full squat/i',
        'lower_back' => '/deadlift|good morning|bent over|superman|hyperextension/i',
        'shoulder' => '/behind the neck|upright|dips|military|overhead/i',
    ];

    /** Starting weight = lift e1RM × ratio, for reps via inverse Epley. [lift, ratio, rounding step] */
    public const LIFT_RATIOS = [
        'Barbell_Bench_Press_-_Medium_Grip' => ['bench', 1.0, 2.5],
        'Dumbbell_Bench_Press' => ['bench', 0.36, 1],
        'Incline_Dumbbell_Press' => ['bench', 0.32, 1],
        'Machine_Bench_Press' => ['bench', 0.8, 2.5],
        'Close-Grip_Barbell_Bench_Press' => ['bench', 0.85, 2.5],
        'Standing_Military_Press' => ['bench', 0.6, 2.5],
        'Dumbbell_Shoulder_Press' => ['bench', 0.24, 1],
        'Seated_Dumbbell_Press' => ['bench', 0.24, 1],
        'Arnold_Dumbbell_Press' => ['bench', 0.2, 1],
        'Dumbbell_Flyes' => ['bench', 0.15, 1],
        'Barbell_Squat' => ['squat', 1.0, 2.5],
        'Barbell_Full_Squat' => ['squat', 0.95, 2.5],
        'Smith_Machine_Squat' => ['squat', 0.9, 2.5],
        'Leg_Press' => ['squat', 1.8, 5],
        'Goblet_Squat' => ['squat', 0.3, 1],
        'Dumbbell_Lunges' => ['squat', 0.2, 1],
        'Barbell_Deadlift' => ['deadlift', 1.0, 2.5],
        'Romanian_Deadlift' => ['deadlift', 0.6, 2.5],
        'Stiff-Legged_Dumbbell_Deadlift' => ['deadlift', 0.25, 1],
        'Barbell_Hip_Thrust' => ['deadlift', 0.9, 2.5],
        'Bent_Over_Barbell_Row' => ['deadlift', 0.5, 2.5],
        'One-Arm_Dumbbell_Row' => ['deadlift', 0.25, 1],
        'Seated_Cable_Rows' => ['deadlift', 0.5, 2.5],
        'Wide-Grip_Lat_Pulldown' => ['deadlift', 0.45, 2.5],
    ];

    /** [sets, reps, rest] for compound / isolation. */
    public const PRESCRIPTION = [
        'build_muscle' => [[4, 10, 90], [3, 12, 75]],
        'lose_fat' => [[3, 15, 45], [3, 15, 45]],
        'get_stronger' => [[5, 5, 150], [3, 10, 90]],
        'stay_fit' => [[3, 12, 60], [3, 12, 60]],
    ];

    public const MINUTES_TO_EXERCISES = [30 => 4, 45 => 5, 60 => 6, 90 => 7];

    private Randomizer $random;

    /** @var Collection<string, Exercise> keyed by source_id */
    private Collection $pool;

    /** @var array<int, true> exercise ids used anywhere in the plan */
    private array $usedInPlan = [];

    public static function splitFor(int $days, Experience $experience, bool $fullBody = false): array
    {
        return match (max(1, min(6, $days))) {
            1 => ['full_a'],
            2 => ['full_a', 'full_b'],
            3 => $experience === Experience::Beginner || $fullBody ? ['full_a', 'full_b', 'full_c'] : ['push', 'pull', 'legs'],
            4 => ['upper', 'lower', 'upper', 'lower'],
            5 => ['push', 'pull', 'legs', 'upper', 'lower'],
            6 => ['push', 'pull', 'legs', 'push', 'pull', 'legs'],
        };
    }

    public static function wantsFullBody(UserProfile $profile): bool
    {
        return in_array('full', $profile->focus_areas ?? [], true);
    }

    public static function templateLabel(string $template): string
    {
        return match ($template) {
            'full_a' => __('Seluruh Tubuh A'),
            'full_b' => __('Seluruh Tubuh B'),
            'full_c' => __('Seluruh Tubuh C'),
            'upper' => __('Tubuh Atas'),
            'lower' => __('Tubuh Bawah'),
            'push' => __('Dorong'),
            'pull' => __('Tarik'),
            'legs' => __('Kaki'),
        };
    }

    /**
     * Pure plan description (no writes).
     *
     * @return list<array{name: string, template: string, items: list<array>}>
     */
    public function build(UserProfile $profile): array
    {
        $this->random = new Randomizer(new Mt19937($this->seed($profile)));
        $this->usedInPlan = [];
        $this->pool = $this->loadPool($profile);

        $count = self::MINUTES_TO_EXERCISES[$profile->session_minutes] ?? 6;
        if ($profile->experience === Experience::Beginner) {
            $count = min($count, 5);
        }
        $focus = $profile->focus_areas ?? [];

        $days = [];
        foreach (self::splitFor($profile->days_per_week, $profile->experience, self::wantsFullBody($profile)) as $i => $template) {
            $slots = $this->chooseSlots(self::TEMPLATES[$template], $focus, $count);
            $usedInDay = [];
            $picked = [];
            foreach ($slots as $slot) {
                if ($exercise = $this->pick($slot, $usedInDay)) {
                    $usedInDay[$exercise->id] = true;
                    $this->usedInPlan[$exercise->id] = true;
                    $picked[] = $exercise;
                }
            }
            // Compound before isolation, by the exercise's real mechanic (stable within each group).
            $items = collect($picked)->sortBy(fn ($e, $i) => [$e->mechanic === 'compound' ? 0 : 1, $i])
                ->map(fn ($e) => $this->prescribe($e, $e->mechanic === 'compound' ? 'compound' : 'isolation', $profile))
                ->values()->all();
            $days[] = [
                'name' => __('Hari :n · :label', ['n' => $i + 1, 'label' => self::templateLabel($template)]),
                'template' => $template,
                'items' => $items,
            ];
        }

        return $days;
    }

    /** Archives the previous plan and stores a new one. */
    public function generate(UserProfile $profile): Collection
    {
        $days = $this->build($profile);

        return DB::transaction(function () use ($profile, $days) {
            Routine::withoutGlobalScopes()->where('user_id', $profile->user_id)
                ->where('source', RoutineSource::Plan)->whereNull('archived_at')->update(['archived_at' => now()]);

            return collect($days)->map(function ($day, $i) use ($profile) {
                $routine = new Routine(['name' => $day['name'], 'source' => RoutineSource::Plan, 'day_index' => $i, 'split' => $day['template']]);
                $routine->user_id = $profile->user_id;
                $routine->save();
                foreach ($day['items'] as $order => $item) {
                    $routine->items()->create($item + ['sort_order' => $order]);
                }

                return $routine;
            });
        });
    }

    public function planName(UserProfile $profile): string
    {
        $split = self::splitFor($profile->days_per_week, $profile->experience, self::wantsFullBody($profile));
        $kind = match ($split[0]) {
            'full_a' => __('Seluruh Tubuh'),
            'upper' => __('Atas/Bawah'),
            default => count($split) === 5 ? __('PPL + Atas/Bawah') : __('Push/Pull/Legs'),
        };

        return $profile->goal->label().' · '.$kind;
    }

    /** Keep the first two (main) slots, promote focus slots, cut to $count, then compounds first. */
    private function chooseSlots(array $template, array $focus, int $count): array
    {
        $head = array_slice($template, 0, 2);
        $tail = array_slice($template, 2);
        usort($tail, fn ($a, $b) => (int) ! in_array(self::SLOTS[$a][1], $focus) <=> (int) ! in_array(self::SLOTS[$b][1], $focus));
        $slots = array_slice([...$head, ...$tail], 0, $count);

        $compound = array_filter($slots, fn ($s) => self::SLOTS[$s][2] === 'compound');
        $isolation = array_filter($slots, fn ($s) => self::SLOTS[$s][2] !== 'compound');

        return [...$compound, ...$isolation];
    }

    private function pick(string $slot, array $usedInDay): ?Exercise
    {
        [$muscles, , $mechanic, $preferred] = self::SLOTS[$slot];

        $curated = collect($preferred)->map(fn ($id) => $this->pool[$id] ?? null)->filter()->values();
        // Light variety: rotate between the top viable choices.
        $top = $curated->reject(fn ($e) => isset($usedInDay[$e->id]))->take(2)->all();
        $ordered = collect($top ? $this->random->shuffleArray($top) : [])->merge($curated);

        $fallback = $this->pool->filter(fn ($e) => $e->mechanic === $mechanic
            && $e->primaryMuscles->pluck('slug')->intersect($muscles)->isNotEmpty())->values();
        $fallback = collect($fallback->isEmpty() ? [] : $this->random->shuffleArray($fallback->all()));

        $candidates = $ordered->merge($fallback)->reject(fn ($e) => isset($usedInDay[$e->id]));

        return $candidates->first(fn ($e) => ! isset($this->usedInPlan[$e->id])) ?? $candidates->first();
    }

    private function prescribe(Exercise $exercise, string $mechanic, UserProfile $profile): array
    {
        [$sets, $reps, $rest] = self::PRESCRIPTION[$profile->goal->value][$mechanic === 'compound' ? 0 : 1];
        if ($profile->experience === Experience::Beginner) {
            $sets = max(2, $sets - 1);
        }

        $item = ['exercise_id' => $exercise->id, 'target_sets' => $sets, 'rest_seconds' => $rest,
            'target_reps' => null, 'target_seconds' => null, 'target_weight_kg' => null];

        if ($exercise->tracking_type === TrackingType::Duration) {
            $item['target_seconds'] = ['beginner' => 30, 'intermediate' => 45, 'advanced' => 60][$profile->experience->value];

            return $item;
        }

        $item['target_reps'] = $exercise->tracking_type === TrackingType::BodyweightReps ? max($reps, 10) : $reps;

        if ($ratio = self::LIFT_RATIOS[$exercise->source_id] ?? null) {
            [$lift, $factor, $step] = $ratio;
            $oneRm = $profile->{$lift.'_1rm'};
            if ($oneRm) {
                $weight = Formula::roundTo(Formula::weightForReps($oneRm * $factor, $item['target_reps']) * 0.9, $step);
                $item['target_weight_kg'] = $weight > 0 ? $weight : null;
            }
        }

        return $item;
    }

    private function loadPool(UserProfile $profile): Collection
    {
        $equipment = self::EQUIPMENT[$profile->equipment_level->value] ?? self::EQUIPMENT['gym'];
        $blocked = collect($profile->limitations ?? [])->map(fn ($l) => self::LIMITATIONS[$l] ?? null)->filter();

        return Exercise::withoutGlobalScopes()
            ->whereNull('user_id')
            ->whereIn('category', ['strength', 'powerlifting'])
            ->where('level', '!=', 'expert')
            ->whereIn('equipment', $equipment)
            ->with('primaryMuscles')
            ->orderBy('id')
            ->get()
            ->reject(fn ($e) => $blocked->contains(fn ($pattern) => preg_match($pattern, $e->name)))
            ->keyBy('source_id');
    }

    private function seed(UserProfile $profile): int
    {
        return crc32(json_encode([
            $profile->user_id, $profile->goal->value, $profile->experience->value, $profile->equipment_level->value,
            $profile->days_per_week, $profile->session_minutes, $profile->focus_areas, $profile->limitations,
        ]));
    }
}
