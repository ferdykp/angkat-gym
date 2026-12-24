<?php

namespace App\Services;

use App\Enums\PrType;
use App\Enums\SetType;
use App\Enums\WorkoutStatus;
use App\Models\PersonalRecord;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutSet;
use App\Support\Formula;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PersonalRecordDetector
{
    /**
     * Compares the workout's best sets against stored records and upserts improvements.
     *
     * @return list<PersonalRecord> records newly set by this workout
     */
    public function detect(Workout $workout): array
    {
        $new = [];
        $sets = $workout->sets()->where('is_completed', true)->where('set_type', '!=', SetType::Warmup)->get();

        foreach ($sets->groupBy('exercise_id') as $exerciseId => $exerciseSets) {
            $existing = PersonalRecord::withoutGlobalScopes()
                ->where('user_id', $workout->user_id)->where('exercise_id', $exerciseId)->get()->keyBy(fn ($r) => $r->type->value);

            foreach ($this->bests($exerciseSets) as $type => [$value, $set]) {
                $current = $existing[$type] ?? null;
                if ($current && $value <= $current->value) {
                    continue;
                }
                $new[] = $this->store($workout->user_id, (int) $exerciseId, $type, $value, $set, $workout);
            }
        }

        return $new;
    }

    /**
     * Recomputes records and their history from all finished workouts (after deleting a workout or importing history),
     * replaying the workouts in order so every improvement becomes a history entry.
     */
    public function rebuild(User $user, iterable $exerciseIds): void
    {
        foreach ($exerciseIds as $exerciseId) {
            PersonalRecord::withoutGlobalScopes()->where('user_id', $user->id)->where('exercise_id', $exerciseId)->delete();
            DB::table('personal_record_history')->where('user_id', $user->id)->where('exercise_id', $exerciseId)->delete();

            $sets = WorkoutSet::query()
                ->select('workout_sets.*')
                ->join('workouts', 'workouts.id', '=', 'workout_sets.workout_id')
                ->where('workouts.user_id', $user->id)
                ->where('workouts.status', WorkoutStatus::Finished)
                ->where('workout_sets.exercise_id', $exerciseId)
                ->where('workout_sets.is_completed', true)
                ->where('workout_sets.set_type', '!=', SetType::Warmup)
                ->orderBy('workouts.finished_at')
                ->with('workout')
                ->get();

            $running = [];
            foreach ($sets->groupBy('workout_id') as $workoutSets) {
                foreach ($this->bests($workoutSets) as $type => [$value, $set]) {
                    if ($value > ($running[$type] ?? 0)) {
                        $running[$type] = $value;
                        $this->store($user->id, (int) $exerciseId, $type, $value, $set, $set->workout);
                    }
                }
            }
        }
    }

    /**
     * Best value per PR type; earliest set wins ties.
     *
     * @return array<string, array{float, WorkoutSet}>
     */
    public function bests(Collection $sets): array
    {
        $bests = [];
        foreach ($sets as $set) {
            $weight = (float) $set->weight_kg;
            $reps = (int) $set->reps;
            $candidates = [
                PrType::MaxReps->value => $reps > 0 ? $reps : null,
                PrType::MaxWeight->value => $weight > 0 && $reps > 0 ? $weight : null,
                PrType::E1rm->value => $weight > 0 && $reps > 0 && $reps <= Formula::E1RM_MAX_REPS ? Formula::e1rm($weight, $reps) : null,
                PrType::SetVolume->value => $weight > 0 && $reps > 0 ? $weight * $reps : null,
                PrType::MaxDuration->value => $set->duration_seconds > 0 ? (int) $set->duration_seconds : null,
                PrType::MaxDistance->value => $set->distance_m > 0 ? (int) $set->distance_m : null,
            ];
            foreach ($candidates as $type => $value) {
                if ($value !== null && $value > ($bests[$type][0] ?? 0)) {
                    $bests[$type] = [(float) $value, $set];
                }
            }
        }

        return $bests;
    }

    private function store(int $userId, int $exerciseId, string $type, float $value, WorkoutSet $set, Workout $workout): PersonalRecord
    {
        $record = PersonalRecord::withoutGlobalScopes()->firstOrNew(['user_id' => $userId, 'exercise_id' => $exerciseId, 'type' => $type]);
        $record->user_id = $userId;
        $record->fill([
            'value' => $value,
            'weight_kg' => $set->weight_kg,
            'reps' => $set->reps,
            'workout_id' => $workout->id,
            'achieved_at' => $workout->finished_at ?? now(),
        ])->save();
        DB::table('personal_record_history')->insert([
            'user_id' => $userId, 'exercise_id' => $exerciseId, 'workout_id' => $workout->id,
            'type' => $type, 'value' => $value, 'achieved_at' => $record->achieved_at,
        ]);

        return $record;
    }
}
