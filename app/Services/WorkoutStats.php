<?php

namespace App\Services;

use App\Enums\SetType;
use App\Enums\WorkoutStatus;
use App\Models\BodyMeasurement;
use App\Models\Exercise;
use App\Models\Muscle;
use App\Models\PersonalRecord;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutSet;
use App\Support\Clock;
use App\Support\Formula;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Read-side numbers for Report, Training and exercise history.
 * Heavy aggregates are cached per user and invalidated by bumping a version key.
 */
class WorkoutStats
{
    public function flush(int $userId): void
    {
        Cache::forever("stats:{$userId}:v", $this->version($userId) + 1);
    }

    /** @return array{workouts: int, minutes: int, volume: float} */
    public function totals(User $user): array
    {
        return $this->remember($user, 'totals', function () use ($user) {
            $row = $this->finished($user)->selectRaw('count(*) as c, coalesce(sum(duration_seconds),0) as d, coalesce(sum(total_volume_kg),0) as v')->first();

            return ['workouts' => (int) $row->c, 'minutes' => intdiv((int) $row->d, 60), 'volume' => (float) $row->v];
        });
    }

    /** Current week strip plus averages. */
    public function week(User $user, ?Carbon $today = null): array
    {
        $today = ($today ?? Clock::now($user))->copy()->startOfDay();
        $weekStartsOn = $user->profile?->week_starts_on ?? 1;
        $start = $today->copy()->startOfWeek($weekStartsOn);

        $workouts = $this->finished($user)->where('finished_at', '>=', Clock::db($start))->get(['finished_at', 'duration_seconds']);
        $trainedDays = $workouts->map(fn ($w) => Clock::local($w->finished_at, $user)->toDateString())->unique();

        $days = collect(range(0, 6))->map(function ($i) use ($start, $today, $trainedDays) {
            $date = $start->copy()->addDays($i);

            return [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('D'),
                'day' => $date->day,
                'trained' => $trainedDays->contains($date->toDateString()),
                'today' => $date->equalTo($today),
            ];
        });

        $first = $this->finished($user)->min('finished_at');
        $weeks = $first ? max(1, (int) ceil(Carbon::parse($first)->diffInDays($today->copy()->endOfDay()) / 7)) : 1;

        return [
            'days' => $days->all(),
            'count' => $trainedDays->count(),
            'today_minutes' => intdiv((int) $workouts->filter(fn ($w) => Clock::local($w->finished_at, $user)->isSameDay($today))->sum('duration_seconds'), 60),
            'week_minutes' => intdiv((int) $workouts->sum('duration_seconds'), 60),
            'avg_weekly_minutes' => intdiv($this->totals($user)['minutes'], $weeks),
            'streak_weeks' => $this->streakWeeks($user, $today, $weekStartsOn),
            'goal' => $user->profile?->days_per_week ?? 3,
        ];
    }

    /** Consecutive weeks (ending this or last week) with at least one workout. */
    public function streakWeeks(User $user, Carbon $today, int $weekStartsOn = 1): int
    {
        $weeks = $this->finished($user)->where('finished_at', '>=', Clock::db($today->copy()->subWeeks(52)))->pluck('finished_at')
            ->map(fn ($d) => Clock::local($d, $user)->startOfWeek($weekStartsOn)->toDateString())->unique()->flip();

        $cursor = $today->copy()->startOfWeek($weekStartsOn);
        if (! isset($weeks[$cursor->toDateString()])) {
            $cursor->subWeek();
        }
        $streak = 0;
        while (isset($weeks[$cursor->toDateString()])) {
            $streak++;
            $cursor->subWeek();
        }

        return $streak;
    }

    /**
     * Completed working sets per muscle (primary = 1, secondary = 0.5) over the last $days days.
     *
     * @return array<string, float> slug => set count
     */
    public function muscleSets(User $user, int $days = 7): array
    {
        return $this->remember($user, "muscles:{$days}", function () use ($user, $days) {
            $rows = DB::table('workout_sets')
                ->join('workouts', 'workouts.id', '=', 'workout_sets.workout_id')
                ->join('exercise_muscle', 'exercise_muscle.exercise_id', '=', 'workout_sets.exercise_id')
                ->join('muscles', 'muscles.id', '=', 'exercise_muscle.muscle_id')
                ->where('workouts.user_id', $user->id)
                ->where('workouts.status', WorkoutStatus::Finished->value)
                ->where('workouts.finished_at', '>=', now()->subDays($days))
                ->where('workout_sets.is_completed', true)
                ->where('workout_sets.set_type', '!=', SetType::Warmup->value)
                ->groupBy('muscles.slug', 'exercise_muscle.role')
                ->selectRaw('muscles.slug, exercise_muscle.role, count(*) as c')
                ->get();

            $sets = [];
            foreach ($rows as $row) {
                $sets[$row->slug] = ($sets[$row->slug] ?? 0.0) + (int) $row->c * ($row->role === 'primary' ? 1.0 : 0.5);
            }
            arsort($sets);

            return $sets;
        });
    }

    /** Set counts scaled to 0..1 for the body map (10+ weekly sets per muscle = full). */
    public function muscleIntensity(User $user, int $days = 7): array
    {
        $full = 10 * max(1, $days / 7);

        return array_map(fn ($c) => min(1, $c / $full), $this->muscleSets($user, $days));
    }

    /** @return list<array{week: string, label: string, volume: float, minutes: int, workouts: int}> */
    public function weekly(User $user, int $weeks = 8): array
    {
        return $this->remember($user, "weekly:{$weeks}", function () use ($user, $weeks) {
            $start = Clock::now($user)->startOfWeek()->subWeeks($weeks - 1);
            $rows = $this->finished($user)->where('finished_at', '>=', Clock::db($start))->get(['finished_at', 'duration_seconds', 'total_volume_kg'])
                ->groupBy(fn ($w) => Clock::local($w->finished_at, $user)->startOfWeek()->toDateString());

            return collect(range(0, $weeks - 1))->map(function ($i) use ($start, $rows) {
                $week = $start->copy()->addWeeks($i);
                $group = $rows[$week->toDateString()] ?? collect();

                return [
                    'week' => $week->toDateString(),
                    'label' => $week->translatedFormat('j M'),
                    'volume' => round((float) $group->sum('total_volume_kg')),
                    'minutes' => intdiv((int) $group->sum('duration_seconds'), 60),
                    'workouts' => $group->count(),
                ];
            })->all();
        });
    }

    /** @return list<array{date: string, weight: float, bmi: ?float}> */
    public function bodyWeight(User $user, int $limit = 60): array
    {
        $height = $user->profile?->height_cm;

        return BodyMeasurement::withoutGlobalScopes()->where('user_id', $user->id)
            ->orderByDesc('measured_on')->limit($limit)->get()->reverse()
            ->map(fn ($m) => [
                'date' => $m->measured_on->toDateString(),
                'weight' => $m->weight_kg,
                'bmi' => $height ? Formula::bmi($m->weight_kg, $height) : null,
            ])->values()->all();
    }

    public function recentRecords(User $user, int $days = 30)
    {
        return PersonalRecord::withoutGlobalScopes()->where('user_id', $user->id)
            ->where('achieved_at', '>=', now()->subDays($days))
            ->with('exercise')->orderByDesc('achieved_at')->get();
    }

    /** Finished workouts in a month, keyed by Y-m-d. */
    public function calendar(User $user, Carbon $month): array
    {
        return $this->finished($user)
            ->whereBetween('finished_at', [Clock::db($month->copy()->startOfMonth()), Clock::db($month->copy()->endOfMonth())])
            ->orderBy('finished_at')
            ->get(['client_uuid', 'name', 'finished_at', 'duration_seconds', 'total_volume_kg', 'total_sets'])
            ->groupBy(fn ($w) => Clock::local($w->finished_at, $user)->toDateString())
            ->map(fn ($day) => $day->map(fn ($w) => [
                'uuid' => $w->client_uuid,
                'name' => $w->name,
                'time' => Clock::local($w->finished_at, $user)->format('H:i'),
                'minutes' => intdiv($w->duration_seconds, 60),
                'volume' => $w->total_volume_kg,
                'sets' => $w->total_sets,
            ])->all())
            ->all();
    }

    /**
     * Per-session history of one exercise for charts and the history tab.
     *
     * @return array{sessions: list<array>, records: list<array>}
     */
    public function exerciseHistory(Exercise $exercise, ?User $user = null): array
    {
        $user ??= Auth::user();

        $sets = WorkoutSet::query()
            ->select('workout_sets.*', 'workouts.finished_at', 'workouts.client_uuid', 'workouts.name as workout_name')
            ->join('workouts', 'workouts.id', '=', 'workout_sets.workout_id')
            ->where('workouts.user_id', $user->id)
            ->where('workouts.status', WorkoutStatus::Finished->value)
            ->where('workout_sets.exercise_id', $exercise->id)
            ->where('workout_sets.is_completed', true)
            ->orderByDesc('workouts.finished_at')
            ->orderBy('workout_sets.position')
            ->limit(500)
            ->get();

        $sessions = $sets->groupBy('workout_id')->map(function ($group) use ($user) {
            $working = $group->filter->countsTowardVolume();
            $best = $working->filter(fn ($s) => (int) $s->reps <= Formula::E1RM_MAX_REPS)
                ->sortByDesc(fn ($s) => Formula::e1rm((float) $s->weight_kg, (int) $s->reps))->first();
            $finished = Clock::local(Carbon::parse($group->first()->finished_at), $user);

            return [
                'uuid' => $group->first()->client_uuid,
                'workout' => $group->first()->workout_name,
                'date' => $finished->toDateString(),
                'label' => $finished->translatedFormat('j M'),
                'e1rm' => $best ? Formula::e1rm((float) $best->weight_kg, (int) $best->reps) : 0,
                'max_weight' => (float) $working->max('weight_kg'),
                'max_reps' => (int) $group->max('reps'),
                'volume' => round($working->sum->volume(), 1),
                'sets' => $group->map(fn ($s) => [
                    'type' => $s->set_type->value, 'weight_kg' => $s->weight_kg, 'reps' => $s->reps, 'duration_seconds' => $s->duration_seconds, 'distance_m' => $s->distance_m,
                ])->values()->all(),
            ];
        })->values();

        $records = PersonalRecord::withoutGlobalScopes()->where('user_id', $user->id)->where('exercise_id', $exercise->id)->get()
            ->map(fn ($r) => ['type' => $r->type->value, 'label' => $r->type->label(), 'value' => $r->value, 'weight_kg' => $r->weight_kg, 'reps' => $r->reps, 'date' => Clock::local($r->achieved_at, $user)->toDateString()])
            ->values()->all();

        return ['sessions' => $sessions->all(), 'records' => $records];
    }

    /** Exercises the user has logged, most frequent first (for the Report picker). */
    public function loggedExercises(User $user)
    {
        $ids = DB::table('workout_sets')->join('workouts', 'workouts.id', '=', 'workout_sets.workout_id')
            ->where('workouts.user_id', $user->id)->where('workouts.status', WorkoutStatus::Finished->value)
            ->where('workout_sets.is_completed', true)
            ->groupBy('workout_sets.exercise_id')->orderByRaw('count(*) desc')->limit(50)->pluck('workout_sets.exercise_id');

        return Exercise::withoutGlobalScopes()->whereIn('id', $ids)->get(['id', 'name'])->sortBy(fn ($e) => $ids->search($e->id))->values();
    }

    public function muscleLabels(): array
    {
        return Muscle::all()->mapWithKeys(fn ($m) => [$m->slug => $m->label()])->all();
    }

    private function finished(User $user)
    {
        return Workout::withoutGlobalScopes()->where('user_id', $user->id)->where('status', WorkoutStatus::Finished);
    }

    private function version(int $userId): int
    {
        return (int) Cache::get("stats:{$userId}:v", 0);
    }

    private function remember(User $user, string $key, Closure $callback): mixed
    {
        $key = "stats:{$user->id}:{$this->version($user->id)}:{$key}:".app()->getLocale().':'.Clock::tz($user);

        return Cache::remember($key, now()->addHour(), $callback);
    }
}
