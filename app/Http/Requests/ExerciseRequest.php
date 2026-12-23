<?php

namespace App\Http\Requests;

use App\Enums\Equipment;
use App\Enums\TrackingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExerciseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'equipment' => ['nullable', Rule::enum(Equipment::class)],
            'mechanic' => ['nullable', Rule::in(['compound', 'isolation'])],
            'tracking_type' => ['required', Rule::enum(TrackingType::class)],
            'primary_muscles' => ['required', 'array', 'min:1'],
            'primary_muscles.*' => ['integer', 'exists:muscles,id'],
            'secondary_muscles' => ['nullable', 'array'],
            'secondary_muscles.*' => ['integer', 'exists:muscles,id'],
            'instructions' => ['nullable', 'string', 'max:3000'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['primary_muscles' => __('primary muscles'), 'tracking_type' => __('tracking type'), 'photo' => __('photo')];
    }
}
