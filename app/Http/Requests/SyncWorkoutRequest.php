<?php

namespace App\Http\Requests;

use App\Enums\SetType;
use App\Enums\WorkoutStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncWorkoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'routine_id' => ['nullable', 'integer'],
            'status' => ['required', Rule::enum(WorkoutStatus::class)],
            'started_at' => ['required', 'date'],
            'finished_at' => ['nullable', 'date'],
            'elapsed_seconds' => ['required', 'integer', 'min:0'],
            'exercises' => ['present', 'array', 'max:60'],
            'exercises.*.exercise_id' => ['required', 'integer'],
            'exercises.*.rest_seconds' => ['nullable', 'integer', 'between:0,900'],
            'exercises.*.note' => ['nullable', 'string', 'max:500'],
            'exercises.*.superset_group' => ['nullable', 'integer', 'between:1,60'],
            'exercises.*.progression' => ['nullable', 'numeric', 'between:0,50'],
            'exercises.*.sets' => ['present', 'array', 'max:50'],
            'exercises.*.sets.*.set_type' => ['nullable', Rule::enum(SetType::class)],
            // Negative = assistance (assisted pull-up/dip machine).
            'exercises.*.sets.*.weight_kg' => ['nullable', 'numeric', 'between:-500,2000'],
            'exercises.*.sets.*.reps' => ['nullable', 'integer', 'between:0,1000'],
            'exercises.*.sets.*.duration_seconds' => ['nullable', 'integer', 'between:0,86400'],
            'exercises.*.sets.*.distance_m' => ['nullable', 'integer', 'between:0,1000000'],
            'exercises.*.sets.*.is_completed' => ['boolean'],
            'exercises.*.sets.*.completed_at' => ['nullable', 'date'],
        ];
    }
}
