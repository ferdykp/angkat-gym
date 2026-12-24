<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Http\Requests\ProfileRequest;
use App\Services\PlanGenerator;
use App\Support\Clock;
use App\Support\Images;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('me.index', [
            'user' => $user,
            'profile' => $user->profile,
            'stats' => [
                'workouts' => $user->workouts()->where('status', 'finished')->count(),
                'since' => $user->created_at,
            ],
        ]);
    }

    public function editProfile(Request $request): View
    {
        return view('me.profile', ['profile' => $request->user()->profile]);
    }

    public function updateProfile(ProfileRequest $request, PlanGenerator $plans): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->profile;
        $oldWeight = $profile->weight_kg;
        $attributes = $request->profileAttributes();
        // Keep existing 1RMs unless new lifts were entered.
        foreach (['bench_1rm', 'squat_1rm', 'deadlift_1rm'] as $key) {
            if ($attributes[$key] === null && ! $request->boolean('beginner')) {
                unset($attributes[$key]);
            }
        }
        $profile->update($attributes);

        if ($oldWeight !== $profile->weight_kg) {
            $user->bodyMeasurements()->updateOrCreate(['measured_on' => Clock::now()->startOfDay()], ['weight_kg' => $profile->weight_kg]);
        }

        if ($request->boolean('regenerate')) {
            $plans->generate($profile);

            return redirect()->route('onboarding.result')->with('toast', __('New plan created.'));
        }

        return redirect()->route('me')->with('toast', __('Profile saved.'));
    }

    public function regeneratePlan(Request $request, PlanGenerator $plans): RedirectResponse
    {
        $plans->generate($request->user()->profile);

        return redirect()->route('onboarding.result')->with('toast', __('New plan created. The old plan was archived.'));
    }

    public function updateSettings(Request $request): RedirectResponse|Response
    {
        $data = $request->validate([
            'weight_unit' => ['sometimes', Rule::in(['kg', 'lbs'])],
            'length_unit' => ['sometimes', Rule::in(['cm', 'ft'])],
            'default_rest_seconds' => ['sometimes', 'integer', 'between:0,600'],
            'sound_enabled' => ['sometimes', 'boolean'],
            'vibration_enabled' => ['sometimes', 'boolean'],
            'voice_enabled' => ['sometimes', 'boolean'],
            'reminder_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'week_starts_on' => ['sometimes', Rule::in([0, 1])],
            'theme' => ['sometimes', Rule::in(['system', 'light', 'dark'])],
            'locale' => ['sometimes', Rule::in(SetLocale::SUPPORTED)],
            // Sent by the browser (app.js) whenever the device zone differs; all_with_bc accepts Chrome's "Asia/Calcutta".
            'timezone' => ['sometimes', 'timezone:all_with_bc'],
        ]);
        $request->user()->profile->update($data);
        if (isset($data['locale'])) {
            app()->setLocale($data['locale']);
        }

        return $request->expectsJson() ? response()->noContent() : back()->with('toast', __('Settings saved.'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', [
            'confirmation' => ['required', Rule::in([__('DELETE')])],
            'password' => ['required', 'current_password'],
        ], ['confirmation.in' => __('Type :word to confirm.', ['word' => __('DELETE')])]);

        $user = $request->user();
        $photos = $user->customExercises()->whereNotNull('photo_path')->pluck('photo_path')->all();

        // Log out first: logout() re-saves the remember token, which would re-insert a deleted user.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        DB::transaction(fn () => $user->delete()); // FKs cascade to every user-owned table
        Images::deletePhotos($photos);

        return redirect()->route('login')->with('status', __('Your account and all data were deleted.'));
    }
}
