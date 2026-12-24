<?php

namespace App\Http\Controllers;

use App\Http\Requests\SyncWorkoutRequest;
use App\Models\Routine;
use App\Models\Workout;
use App\Services\EnergyCalculator;
use App\Services\WorkoutSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class WorkoutController extends Controller
{
    public function __construct(private WorkoutSession $session) {}

    /** App shell; the state comes from IndexedDB or GET /api/workouts/{uuid}. Cached by the SW for offline use. */
    public function session(Request $request): View
    {
        return view('workouts.session', ['showGuide' => ! $request->user()->profile->has_seen_workout_guide]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'routine_id' => ['nullable', 'integer'],
        ]);
        $routine = isset($data['routine_id']) ? Routine::findOrFail($data['routine_id']) : null;

        $workout = $this->session->start($request->user(), $data['client_uuid'], $routine);

        return response()->json($this->session->state($workout), $workout->wasRecentlyCreated ? 201 : 200);
    }

    public function state(string $uuid): JsonResponse
    {
        return response()->json($this->session->state(Workout::where('client_uuid', $uuid)->firstOrFail()));
    }

    /** Idempotent upsert of the full client state. */
    public function sync(SyncWorkoutRequest $request, string $uuid): JsonResponse
    {
        $workout = $this->session->sync($request->user(), $uuid, $request->validated());

        return response()->json([
            'uuid' => $workout->client_uuid,
            'status' => $workout->status->value,
            'summary_url' => $workout->isFinished() ? route('workouts.show', $workout) : null,
        ]);
    }

    /** Quit (unfinished) or delete from history. Idempotent: unknown uuid = already gone. */
    public function destroy(Request $request, string $uuid): Response|RedirectResponse
    {
        if ($workout = Workout::where('client_uuid', $uuid)->first()) {
            $this->session->delete($workout);
        }

        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->route('report')->with('toast', __('Session deleted.'));
    }

    /** Summary right after finishing, and the history detail page. */
    public function show(Workout $workout, EnergyCalculator $energy): View
    {
        $workout->load(['sets.exercise', 'personalRecords.exercise']);

        // Same routine (or same name for free workouts), finished just before this one.
        $previous = $workout->isFinished() ? Workout::where('status', 'finished')->where('id', '!=', $workout->id)
            ->where('finished_at', '<', $workout->finished_at)
            ->when($workout->routine_id, fn ($q) => $q->where('routine_id', $workout->routine_id), fn ($q) => $q->where('name', $workout->name))
            ->latest('finished_at')->first(['duration_seconds', 'total_volume_kg', 'total_sets', 'finished_at']) : null;

        return view('workouts.show', [
            'workout' => $workout,
            'previous' => $previous,
            'exercises' => $workout->sets->groupBy('exercise_position'),
            'isNew' => request()->boolean('done'),
            'food' => $workout->calories_kcal ? $energy->foodEquivalent($workout->calories_kcal) : null,
        ]);
    }

    public function guideSeen(Request $request): Response
    {
        $request->user()->profile->update(['has_seen_workout_guide' => true]);

        return response()->noContent();
    }
}
