<?php

namespace App\Http\Controllers;

use App\Enums\RoutineSource;
use App\Http\Requests\ProfileRequest;
use App\Services\PlanGenerator;
use App\Support\Clock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()->profile) {
            return redirect()->route('training');
        }

        return view('onboarding.show');
    }

    public function store(ProfileRequest $request, PlanGenerator $plans): JsonResponse
    {
        $user = $request->user();
        abort_if((bool) $user->profile, 409, __('Profile already exists.'));

        DB::transaction(function () use ($request, $user, $plans) {
            $profile = $user->profile()->create($request->profileAttributes() + ['locale' => app()->getLocale()]);
            $user->setRelation('profile', $profile);
            $user->bodyMeasurements()->updateOrCreate(['measured_on' => Clock::now()->startOfDay()], ['weight_kg' => $profile->weight_kg]);
            $plans->generate($profile);
        });

        return response()->json(['redirect' => route('onboarding.result')], 201);
    }

    public function result(Request $request, PlanGenerator $plans): View
    {
        $profile = $request->user()->profile;
        $routines = $request->user()->routines()->active()->where('source', RoutineSource::Plan)
            ->orderBy('day_index')->with('items.exercise.muscles')->get();

        return view('onboarding.result', [
            'profile' => $profile,
            'routines' => $routines,
            'planName' => $plans->planName($profile),
            'projection' => $this->projection($profile),
        ]);
    }

    /** 8-week e1RM projection; estimates from bodyweight when the user skipped the 1RM step. */
    private function projection($profile): array
    {
        $rate = ['beginner' => 0.03, 'intermediate' => 0.0125, 'advanced' => 0.005][$profile->experience->value];
        $female = $profile->gender === 'female';
        $estimates = ['bench' => $female ? 0.35 : 0.6, 'squat' => $female ? 0.6 : 0.8, 'deadlift' => $female ? 0.75 : 1.0];

        $lifts = [];
        foreach ($estimates as $lift => $ratio) {
            $start = $profile->{$lift.'_1rm'} ?: round($profile->weight_kg * $ratio / 2.5) * 2.5;
            $lifts[$lift] = [
                'estimated' => ! $profile->{$lift.'_1rm'},
                'start' => $start,
                'series' => collect(range(0, 8))->map(fn ($w) => round($start * (1 + $rate) ** $w * 2) / 2)->all(),
            ];
        }

        return $lifts;
    }
}
