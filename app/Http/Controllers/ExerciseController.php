<?php

namespace App\Http\Controllers;

use App\Enums\Equipment;
use App\Http\Requests\ExerciseRequest;
use App\Models\Exercise;
use App\Models\Muscle;
use App\Models\RoutineItem;
use App\Models\WorkoutSet;
use App\Services\WorkoutStats;
use App\Support\Images;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExerciseController extends Controller
{
    public function index(): View
    {
        return view('exercises.index', ['filters' => self::filterOptions()]);
    }

    /** JSON search used by the Exercises tab and the exercise picker. */
    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'muscle' => ['nullable', 'string', 'max:32'],
            'equipment' => ['nullable', 'string', 'max:24'],
            'mechanic' => ['nullable', 'in:compound,isolation'],
            'source' => ['nullable', 'in:builtin,custom'],
        ]);

        $items = Exercise::query()
            ->whereNull('archived_at')
            ->with('muscles')
            ->when($data['q'] ?? null, function ($query, $q) {
                foreach (preg_split('/\s+/', trim($q)) as $word) {
                    $query->where('name', 'like', '%'.addcslashes($word, '%_\\').'%');
                }
            })
            ->when($data['muscle'] ?? null, fn ($q, $slug) => $q->whereHas('primaryMuscles', fn ($m) => $m->where('slug', $slug)))
            ->when($data['equipment'] ?? null, fn ($q, $e) => $q->where('equipment', $e))
            ->when($data['mechanic'] ?? null, fn ($q, $m) => $q->where('mechanic', $m))
            ->when(($data['source'] ?? null) === 'builtin', fn ($q) => $q->whereNull('user_id'))
            ->when(($data['source'] ?? null) === 'custom', fn ($q) => $q->whereNotNull('user_id'))
            ->orderBy('name')
            ->get()
            ->map->toCard();

        $filtered = collect($data)->filter()->isNotEmpty();

        return response()->json([
            'count' => $items->count(),
            'items' => $items,
            // Unfiltered requests also return the user's recently used exercises for one-tap picking.
            'recent' => $filtered ? [] : $this->recent($request),
        ]);
    }

    public function show(Exercise $exercise, WorkoutStats $stats): View
    {
        $exercise->load('muscles');

        return view('exercises.show', [
            'exercise' => $exercise,
            'history' => $stats->exerciseHistory($exercise),
        ]);
    }

    public function history(Exercise $exercise, WorkoutStats $stats): JsonResponse
    {
        return response()->json($stats->exerciseHistory($exercise));
    }

    public function create(): View
    {
        return view('exercises.form', ['exercise' => new Exercise(['tracking_type' => 'weight_reps']), 'muscles' => Muscle::orderBy('name_id')->get()]);
    }

    public function store(ExerciseRequest $request): RedirectResponse
    {
        $exercise = $request->user()->customExercises()->create($this->attributes($request));
        $this->syncMuscles($exercise, $request);

        return redirect()->route('exercises.show', $exercise)->with('toast', __('Exercise created.'));
    }

    public function edit(Exercise $exercise): View
    {
        $this->authorize('update', $exercise);

        return view('exercises.form', ['exercise' => $exercise->load('muscles'), 'muscles' => Muscle::orderBy('name_id')->get()]);
    }

    public function update(ExerciseRequest $request, Exercise $exercise): RedirectResponse
    {
        $this->authorize('update', $exercise);

        $attributes = $this->attributes($request);
        if (($request->boolean('remove_photo') || $request->hasFile('photo')) && $exercise->photo_path) {
            Images::deletePhotos([$exercise->photo_path]);
            $attributes['photo_path'] ??= null;
        }
        $exercise->update($attributes);
        $this->syncMuscles($exercise, $request);

        return redirect()->route('exercises.show', $exercise)->with('toast', __('Changes saved.'));
    }

    public function destroy(Exercise $exercise): RedirectResponse
    {
        $this->authorize('delete', $exercise);

        // Logged sets would cascade away with the exercise: archive it instead so history and records stay.
        if (WorkoutSet::where('exercise_id', $exercise->id)->exists()) {
            RoutineItem::where('exercise_id', $exercise->id)->delete();
            $exercise->update(['archived_at' => now()]);

            return redirect()->route('exercises')->with('toast', __('Exercise removed. Its logged history is kept.'));
        }

        if ($exercise->photo_path) {
            Images::deletePhotos([$exercise->photo_path]);
        }
        $exercise->delete();

        return redirect()->route('exercises')->with('toast', __('Exercise deleted.'));
    }

    /** Up to 8 exercises from the user's latest workouts, most recent first. */
    private function recent(Request $request): array
    {
        $ids = WorkoutSet::query()
            ->join('workouts', 'workouts.id', '=', 'workout_sets.workout_id')
            ->where('workouts.user_id', $request->user()->id)
            ->groupBy('workout_sets.exercise_id')
            ->orderByRaw('max(workouts.started_at) desc')
            ->limit(8)
            ->pluck('workout_sets.exercise_id');

        return Exercise::with('muscles')->whereNull('archived_at')->whereIn('id', $ids)->get()
            ->sortBy(fn ($e) => $ids->search($e->id))->map->toCard()->values()->all();
    }

    public static function filterOptions(): array
    {
        return [
            'muscle' => Muscle::orderBy('name_id')->get()->map(fn ($m) => ['value' => $m->slug, 'label' => $m->label()])->values(),
            'equipment' => collect(Equipment::options())->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'mechanic' => [['value' => 'compound', 'label' => __('Compound')], ['value' => 'isolation', 'label' => __('Isolation')]],
            'source' => [['value' => 'builtin', 'label' => __('Built-in')], ['value' => 'custom', 'label' => __('Custom')]],
        ];
    }

    private function attributes(ExerciseRequest $request): array
    {
        $attributes = [
            'name' => $request->validated('name'),
            'equipment' => $request->validated('equipment'),
            'mechanic' => $request->validated('mechanic'),
            'tracking_type' => $request->validated('tracking_type'),
            'category' => 'strength',
            'instructions' => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $request->validated('instructions'))))),
        ];
        if ($request->hasFile('photo')) {
            $attributes['photo_path'] = Images::storePhoto($request->file('photo'));
        }

        return $attributes;
    }

    private function syncMuscles(Exercise $exercise, ExerciseRequest $request): void
    {
        $sync = [];
        foreach ($request->validated('secondary_muscles') ?? [] as $id) {
            $sync[$id] = ['role' => 'secondary'];
        }
        foreach ($request->validated('primary_muscles') as $id) {
            $sync[$id] = ['role' => 'primary'];
        }
        $exercise->muscles()->sync($sync);
    }
}
