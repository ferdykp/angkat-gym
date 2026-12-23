<?php

namespace App\Http\Requests;

use App\Enums\EquipmentLevel;
use App\Enums\Experience;
use App\Enums\Goal;
use App\Support\Formula;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Onboarding answers; also used by "Profil saya" in the Me tab. */
class ProfileRequest extends FormRequest
{
    /** "full" = whole body: balanced plan, full-body split for up to 3 days a week. */
    public const FOCUS = ['full', 'chest', 'back', 'shoulders', 'arms', 'core', 'legs', 'glutes'];

    /** @return array<string, string> focus value => label */
    public static function focusOptions(): array
    {
        return [
            'full' => __('Seluruh tubuh'), 'chest' => __('Dada'), 'back' => __('Punggung'), 'shoulders' => __('Bahu'),
            'arms' => __('Lengan'), 'core' => __('Perut'), 'legs' => __('Kaki'), 'glutes' => __('Bokong'),
        ];
    }

    public const MOTIVATIONS = ['look_better', 'health', 'strength', 'confidence', 'energy', 'sport'];

    /** The Me > profile form posts weights/height in the user's display units. */
    protected function prepareForValidation(): void
    {
        if ($this->input('display_weight_unit') === 'lbs') {
            foreach (['weight_kg', 'target_weight_kg'] as $field) {
                if (is_numeric($this->input($field))) {
                    $this->merge([$field => round($this->input($field) / 2.20462, 1)]);
                }
            }
            $lifts = $this->input('lifts', []);
            foreach ($lifts as $lift => $values) {
                if (is_numeric($values['weight'] ?? null)) {
                    $lifts[$lift]['weight'] = round($values['weight'] / 2.20462, 1);
                }
            }
            $this->merge(['lifts' => $lifts]);
        }
        if ($this->input('display_length_unit') === 'ft' && is_numeric($this->input('height_in'))) {
            $this->merge(['height_cm' => round($this->input('height_in') * 2.54, 1)]);
        }
    }

    public function rules(): array
    {
        return [
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'goal' => ['required', Rule::enum(Goal::class)],
            'experience' => ['required', Rule::enum(Experience::class)],
            'birth_year' => ['required', 'integer', 'between:1920,'.(now()->year - 10)],
            'height_cm' => ['required', 'numeric', 'between:100,250'],
            'weight_kg' => ['required', 'numeric', 'between:30,300'],
            'target_weight_kg' => ['nullable', 'numeric', 'between:30,300'],
            'focus_areas' => ['nullable', 'array'],
            'focus_areas.*' => [Rule::in(self::FOCUS)],
            'equipment_level' => ['required', Rule::enum(EquipmentLevel::class)],
            'days_per_week' => ['required', 'integer', 'between:1,6'],
            'training_days' => ['nullable', 'array', 'max:7'],
            'training_days.*' => ['integer', 'between:0,6'],
            'session_minutes' => ['required', Rule::in([30, 45, 60, 90])],
            'beginner' => ['boolean'],
            'lifts' => ['nullable', 'array'],
            'lifts.*.weight' => ['nullable', 'numeric', 'between:0,600'],
            'lifts.*.reps' => ['nullable', 'integer', 'between:1,30'],
            'limitations' => ['nullable', 'array'],
            'limitations.*' => [Rule::in(['knee', 'lower_back', 'shoulder'])],
            'motivations' => ['nullable', 'array'],
            'motivations.*' => [Rule::in(self::MOTIVATIONS)],
            'weight_unit' => ['nullable', Rule::in(['kg', 'lbs'])],
            'length_unit' => ['nullable', Rule::in(['cm', 'ft'])],
        ];
    }

    /** Validated answers mapped to user_profiles columns; 1RMs computed with Epley. */
    public function profileAttributes(): array
    {
        $data = $this->validated();
        $attributes = collect($data)->except(['lifts', 'beginner', 'weight_unit', 'length_unit'])->all()
            + ['focus_areas' => [], 'training_days' => [], 'limitations' => [], 'motivations' => []];
        if (in_array('full', $attributes['focus_areas'], true)) {
            $attributes['focus_areas'] = ['full']; // whole body excludes single areas
        }

        foreach (['bench', 'squat', 'deadlift'] as $lift) {
            $weight = (float) ($data['lifts'][$lift]['weight'] ?? 0);
            $reps = (int) ($data['lifts'][$lift]['reps'] ?? 0);
            $attributes[$lift.'_1rm'] = ! ($data['beginner'] ?? false) && $weight > 0 && $reps > 0 ? Formula::e1rm($weight, $reps) : null;
        }
        foreach (['weight_unit', 'length_unit'] as $unit) {
            if (! empty($data[$unit])) {
                $attributes[$unit] = $data[$unit];
            }
        }

        return $attributes;
    }
}
