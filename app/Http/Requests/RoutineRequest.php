<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoutineRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['present', 'array', 'max:40'],
            'items.*.exercise_id' => ['required', 'integer', Rule::exists('exercises', 'id')
                ->where(fn ($q) => $q->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $userId))->whereNull('archived_at'))],
            'items.*.target_sets' => ['required', 'integer', 'between:1,20'],
            'items.*.target_reps' => ['nullable', 'integer', 'between:1,200'],
            'items.*.target_seconds' => ['nullable', 'integer', 'between:1,7200'],
            'items.*.target_distance_m' => ['nullable', 'integer', 'between:1,1000000'],
            'items.*.target_weight_kg' => ['nullable', 'numeric', 'between:-500,1000'],
            'items.*.rest_seconds' => ['required', 'integer', 'between:0,600'],
            'items.*.superset_group' => ['nullable', 'integer', 'between:1,40'],
        ];
    }
}
