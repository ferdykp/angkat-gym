<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BodyMeasurementController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'weight' => ['required', 'numeric', 'between:20,700'],
            'unit' => ['required', Rule::in(['kg', 'lbs'])],
            'measured_on' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $kg = round($data['unit'] === 'lbs' ? $data['weight'] / 2.20462 : $data['weight'], 1);
        $date = $data['measured_on'] ?? today()->toDateString();

        $user->bodyMeasurements()->updateOrCreate(['measured_on' => $date], ['weight_kg' => $kg]);
        if ($date === today()->toDateString() || ! $user->bodyMeasurements()->where('measured_on', '>', $date)->exists()) {
            $user->profile->update(['weight_kg' => $kg]);
        }

        return back()->with('toast', __('Berat badan dicatat.'));
    }
}
