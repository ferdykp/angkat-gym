<?php

namespace App\Services;

use App\Enums\Equipment;
use App\Enums\PrType;
use App\Enums\SetType;
use App\Enums\WorkoutStatus;
use App\Models\Exercise;
use App\Models\PersonalRecord;
use App\Models\Routine;
use App\Models\RoutineItem;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutSet;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lifecycle of a workout: start (prefilled sets), idempotent sync of the client state, finish.
 * The client owns the live state; the server stores it and derives totals/PRs on finish.
 */
class WorkoutSession
{
    public function __construct(
        private PersonalRecordDetector $records,
        private WorkoutStats $stats,
    ) {}

    public function start(User $user, string $uuid, ?Routine $routine = null): Workout
    {
        if ($existing = Workout::withoutGlobalScopes()->where('client_uuid', $uuid)->first()) {
            throw_if($existing->user_id !== $user->id, AuthorizationException::class);

            return $existing;
        }

        $items = $routine?->items()->with('exercise')->get() ?? collect();
        $previous = $this->previousSets($user, $items->pluck('exercise_id')->all());

        return DB::transaction(function () use ($user, $uuid, $routine, $items, $previous) {
            $progression = $items->mapWithKeys(fn ($item) => [$item->id => self::progression($item, $previous[$item->exercise_id] ?? collect())]);

            $workout = $user->workouts()->create([
                'client_uuid' => $uuid,
                'routine_id' => $routine?->id,
                'name' => $routine?->name ?? __('Latihan bebas'),
                'status' => WorkoutStatus::Active,
                'started_at' => now(),
                'meta' => [
                    'elapsed_seconds' => 0,
                    'saved_at' => now()->toIso8601String(),
                    'exercises' => $items->map(fn ($item) => [
                        'exercise_id' => $item->exercise_id,
                        'rest_seconds' => $item->rest_seconds,
                        'note' => null,
                        'superset_group' => $item->superset_group,
                        'progression' => $progression[$item->id],
                    ])->values()->all(),
                ],
            ]);

            foreach ($items->values() as $position => $item) {
                $prev = $previous[$item->exercise_id] ?? collect();
                $step = $progression[$item->id];
                for ($i = 0; $i < $item->target_sets; $i++) {
                    $last = $prev[$i] ?? $prev->last();
                    $workout->sets()->create([
                        'exercise_id' => $item->exercise_id,
                        'exercise_position' => $position,
                        'position' => $i,
                        'set_type' => SetType::Normal,
                        // Progression: last weight + one step, back to the target reps.
                        'weight_kg' => $step ? $last->weight_kg + $step : ($last?->weight_kg ?? $item->target_weight_kg),
                        'reps' => $step ? $item->target_reps : ($last?->reps ?? $item->target_reps),
                        'duration_seconds' => $last?->duration_seconds ?? $item->target_seconds,
                        'is_completed' => false,
                    ]);
                }
            }

            return $workout;
        });
    }

    /** Stores the client state. Re-sending the same payload yields the same result. */
    public function sync(User $user, string $uuid, array $payload, bool $retried = false): Workout
    {
        // Exercises the user can no longer see (e.g. a custom one deleted mid-session) are skipped
        // instead of rejecting the request, so the rest of the workout is never lost.
        $visible = Exercise::withoutGlobalScopes()
            ->whereIn('id', collect($payload['exercises'])->pluck('exercise_id'))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->pluck('id')->flip();
        $exercises = collect($payload['exercises'])->filter(fn ($e) => isset($visible[$e['exercise_id']]))->values();
        $status = WorkoutStatus::from($payload['status']);
        // A session left open for days must still sync; cap the timer at 24 h instead of rejecting it.
        $elapsed = min((int) $payload['elapsed_seconds'], 86400);

        try {
            return DB::transaction(function () use ($user, $uuid, $payload, $exercises, $status, $elapsed) {
                // Lock the row so a late "active" sync cannot overwrite a finish that is being saved.
                $workout = Workout::withoutGlobalScopes()->where('client_uuid', $uuid)->lockForUpdate()->first();
                throw_if($workout && $workout->user_id !== $user->id, AuthorizationException::class);

                if ($workout?->isFinished()) {
                    return $workout; // finished workouts are immutable; late or duplicate syncs are ignored
                }

                $workout ??= new Workout(['client_uuid' => $uuid]);
                $workout->user_id = $user->id;
                $workout->fill([
                    'name' => $payload['name'],
                    'routine_id' => Routine::withoutGlobalScopes()->where('user_id', $user->id)->find($payload['routine_id'] ?? null)?->id,
                    'status' => $status === WorkoutStatus::Finished ? WorkoutStatus::Active : $status,
                    'started_at' => self::time($payload['started_at']),
                    'duration_seconds' => $elapsed,
                    'meta' => [
                        'elapsed_seconds' => $elapsed,
                        'saved_at' => now()->toIso8601String(),
                        'exercises' => $exercises->map(fn ($e) => [
                            'exercise_id' => (int) $e['exercise_id'],
                            'rest_seconds' => (int) ($e['rest_seconds'] ?? 90),
                            'note' => $e['note'] ?? null,
                            'superset_group' => $e['superset_group'] ?? null,
                            'progression' => $e['progression'] ?? null,
                        ])->all(),
                    ],
                ])->save();

                $workout->sets()->delete();
                $rows = [];
                foreach ($exercises as $position => $exercise) {
                    foreach ($exercise['sets'] as $i => $set) {
                        $rows[] = [
                            'workout_id' => $workout->id,
                            'exercise_id' => (int) $exercise['exercise_id'],
                            'exercise_position' => $position,
                            'position' => $i,
                            'set_type' => $set['set_type'] ?? SetType::Normal->value,
                            'weight_kg' => $set['weight_kg'] ?? null,
                            'reps' => $set['reps'] ?? null,
                            'duration_seconds' => $set['duration_seconds'] ?? null,
                            'is_completed' => (bool) ($set['is_completed'] ?? false),
                            'completed_at' => isset($set['completed_at']) ? self::time($set['completed_at']) : null,
                        ];
                    }
                }
                WorkoutSet::insert($rows);

                if ($status === WorkoutStatus::Finished) {
                    $this->finish($workout, isset($payload['finished_at']) ? self::time($payload['finished_at']) : null);
                }

                return $workout->refresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            // Two first syncs of a new uuid raced on insert; the row exists now, so apply this one on top (once).
            throw_if($retried, $e);

            return $this->sync($user, $uuid, $payload, true);
        }
    }

    /** Recomputes stored totals after sets were removed outside a sync (e.g. a custom exercise was deleted). */
    public function recalculate(iterable $workoutIds): void
    {
        foreach (Workout::withoutGlobalScopes()->whereIn('id', $workoutIds)->with('sets')->get() as $workout) {
            $totals = $this->totals($workout);
            $workout->update(['total_volume_kg' => $totals['volume'], 'total_sets' => $totals['sets']]);
            $this->stats->flush($workout->user_id);
        }
    }

    /** @return array{volume: float, sets: int} */
    public function totals(Workout $workout): array
    {
        $sets = $workout->sets->filter->countsTowardVolume();

        return [
            'volume' => round($sets->sum(fn ($s) => (float) $s->weight_kg * (int) $s->reps), 2),
            'sets' => $sets->count(),
        ];
    }

    public function finish(Workout $workout, ?Carbon $finishedAt = null): Workout
    {
        if ($workout->isFinished()) {
            return $workout;
        }

        DB::transaction(function () use ($workout, $finishedAt) {
            $workout->load('sets');
            // Drop untouched (never completed) sets so history only holds real work.
            $workout->sets()->where('is_completed', false)->delete();
            $workout->load('sets');
            $totals = $this->totals($workout);

            $workout->update([
                'status' => WorkoutStatus::Finished,
                'finished_at' => $finishedAt ?? now(),
                'total_volume_kg' => $totals['volume'],
                'total_sets' => $totals['sets'],
            ]);

            $this->records->detect($workout);
            $workout->routine?->update(['last_performed_at' => $workout->finished_at]);
        });

        $this->stats->flush($workout->user_id);

        return $workout;
    }

    public function delete(Workout $workout): void
    {
        // reorder(): MySQL rejects DISTINCT with an ORDER BY on columns outside the select list.
        $exerciseIds = $workout->sets()->reorder()->distinct()->pluck('exercise_id');
        $wasFinished = $workout->isFinished();
        $workout->delete();

        if ($wasFinished) {
            $this->records->rebuild($workout->user, $exerciseIds);
            $this->stats->flush($workout->user_id);
        }
    }

    /** Full client state, the same shape the browser keeps in IndexedDB. */
    public function state(Workout $workout): array
    {
        $workout->loadMissing('sets');
        $meta = $workout->meta ?? [];
        $metaExercises = collect($meta['exercises'] ?? []);
        $setsByPosition = $workout->sets->groupBy('exercise_position');

        // Older or imported workouts may lack meta; derive the exercise list from the sets.
        if ($metaExercises->isEmpty()) {
            $metaExercises = $setsByPosition->map(fn ($sets) => ['exercise_id' => $sets->first()->exercise_id, 'rest_seconds' => 90, 'note' => null])->values();
        }

        $exercises = Exercise::with('muscles')->whereIn('id', $metaExercises->pluck('exercise_id'))->get()->keyBy('id');
        // Current records, so the browser can celebrate a PR the moment a set beats one.
        $records = PersonalRecord::withoutGlobalScopes()->where('user_id', $workout->user_id)
            ->whereIn('exercise_id', $metaExercises->pluck('exercise_id'))->whereIn('type', [PrType::MaxWeight, PrType::E1rm])
            ->get()->groupBy('exercise_id');
        // Current records, so the browser can celebrate a PR the moment a set beats one.
        $records = PersonalRecord::withoutGlobalScopes()->where('user_id', $workout->user_id)
            ->whereIn('exercise_id', $metaExercises->pluck('exercise_id'))->whereIn('type', [PrType::MaxWeight, PrType::E1rm])
            ->get()->groupBy('exercise_id');
        $previous = $workout->isFinished() ? [] : $this->previousSets($workout->user, $metaExercises->pluck('exercise_id')->all(), $workout->id);

        $elapsed = (int) ($meta['elapsed_seconds'] ?? $workout->duration_seconds);
        if ($workout->status === WorkoutStatus::Active && isset($meta['saved_at'])) {
            $elapsed += (int) max(0, Carbon::parse($meta['saved_at'])->diffInSeconds(now()));
        }

        return [
            'uuid' => $workout->client_uuid,
            'name' => $workout->name,
            'routine_id' => $workout->routine_id,
            'status' => $workout->status->value,
            'started_at' => $workout->started_at->toIso8601String(),
            'elapsed_seconds' => $elapsed,
            'synced' => true,
            'exercises' => $metaExercises->values()->map(function ($e, $position) use ($exercises, $setsByPosition, $previous, $records) {
                $exercise = $exercises[$e['exercise_id']] ?? null;

                return [
                    'key' => 'e'.$position.'-'.$e['exercise_id'],
                    'exercise' => $exercise?->toCard(),
                    'exercise_id' => $e['exercise_id'],
                    'rest_seconds' => $e['rest_seconds'] ?? 90,
                    'note' => $e['note'] ?? null,
                    'superset_group' => $e['superset_group'] ?? null,
                    'progression' => $e['progression'] ?? null,
                    'best' => [
                        'weight' => (float) ($records[$e['exercise_id']] ?? collect())->firstWhere('type', PrType::MaxWeight)?->value,
                        'e1rm' => (float) ($records[$e['exercise_id']] ?? collect())->firstWhere('type', PrType::E1rm)?->value,
                    ],
                    'previous' => ($previous[$e['exercise_id']] ?? collect())->map(fn ($s) => [
                        'weight_kg' => $s->weight_kg, 'reps' => $s->reps, 'duration_seconds' => $s->duration_seconds,
                    ])->values(),
                    'sets' => ($setsByPosition[$position] ?? collect())->map(fn (WorkoutSet $s) => [
                        'set_type' => $s->set_type->value,
                        'weight_kg' => $s->weight_kg,
                        'reps' => $s->reps,
                        'duration_seconds' => $s->duration_seconds,
                        'is_completed' => $s->is_completed,
                        'completed_at' => $s->completed_at?->toIso8601String(),
                    ])->values(),
                ];
            })->all(),
        ];
    }

    /**
     * Double progression: if every working set of the last session reached the target reps,
     * suggest one weight step up (1 kg for dumbbells/kettlebells, else 2.5 kg).
     *
     * @param  Collection<int, WorkoutSet>  $previous  completed sets of the last session
     */
    public static function progression(RoutineItem $item, Collection $previous): ?float
    {
        $working = $previous->filter(fn ($s) => $s->set_type !== SetType::Warmup);
        if (! $item->target_reps || $working->count() < $item->target_sets
            || $working->contains(fn ($s) => ! $s->weight_kg || (int) $s->reps < $item->target_reps)) {
            return null;
        }

        return in_array($item->exercise->equipment, [Equipment::Dumbbell, Equipment::Kettlebell], true) ? 1.0 : 2.5;
    }

    /** Browser ISO strings are UTC; Eloquent stores the clock time as-is, so convert to the app timezone first. */
    private static function time(string $value): Carbon
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone'));
    }

    /**
     * Completed sets of the most recent finished workout per exercise.
     *
     * @return array<int, Collection<int, WorkoutSet>>
     */
    public function previousSets(User $user, array $exerciseIds, ?int $exceptWorkoutId = null): array
    {
        $result = [];
        foreach (array_unique($exerciseIds) as $exerciseId) {
            $workoutId = WorkoutSet::query()
                ->join('workouts', 'workouts.id', '=', 'workout_sets.workout_id')
                ->where('workouts.user_id', $user->id)
                ->where('workouts.status', WorkoutStatus::Finished)
                ->where('workout_sets.exercise_id', $exerciseId)
                ->when($exceptWorkoutId, fn ($q) => $q->where('workouts.id', '!=', $exceptWorkoutId))
                ->orderByDesc('workouts.finished_at')
                ->value('workouts.id');

            if ($workoutId) {
                $result[$exerciseId] = WorkoutSet::where('workout_id', $workoutId)->where('exercise_id', $exerciseId)
                    ->where('is_completed', true)->orderBy('position')->get();
            }
        }

        return $result;
    }
}
