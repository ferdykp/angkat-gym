<?php

namespace App\Http\Controllers;

use App\Enums\RoutineSource;
use App\Http\Requests\RoutineRequest;
use App\Models\Routine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoutineController extends Controller
{
    /** Program tab: the generated plan and the user's own routines side by side. */
    public function index(): View
    {
        return view('routines.index', [
            'plan' => Routine::active()->where('source', RoutineSource::Plan)->orderBy('day_index')
                ->with('items.exercise.muscles')->get(),
            'routines' => Routine::active()->where('source', RoutineSource::Custom)
                ->with('items.exercise.muscles')->latest('updated_at')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $n = $request->user()->routines()->where('source', RoutineSource::Custom)->count() + 1;

        return view('routines.builder', ['routine' => new Routine(['name' => __('New Workout :n', ['n' => $n])]), 'items' => []]);
    }

    public function store(RoutineRequest $request): JsonResponse
    {
        $routine = DB::transaction(function () use ($request) {
            $routine = $request->user()->routines()->create([
                'name' => $request->validated('name'),
                'notes' => $request->validated('notes'),
                'source' => RoutineSource::Custom,
            ]);
            $this->syncItems($routine, $request->validated('items'));

            return $routine;
        });

        session()->flash('toast', __('Workout saved.'));

        return response()->json(['id' => $routine->id, 'redirect' => route('routines.show', $routine)], 201);
    }

    public function show(Routine $routine): View
    {
        $routine->load('items.exercise.muscles');

        return view('routines.show', ['routine' => $routine]);
    }

    public function edit(Routine $routine): View
    {
        $routine->load('items.exercise.muscles');

        return view('routines.builder', [
            'routine' => $routine,
            'items' => $routine->items->map(fn ($item) => [
                'key' => 'i'.$item->id,
                'exercise' => $item->exercise->toCard(),
                'exercise_id' => $item->exercise_id,
                'target_sets' => $item->target_sets,
                'target_reps' => $item->target_reps,
                'target_seconds' => $item->target_seconds,
                'target_distance_m' => $item->target_distance_m,
                'target_weight_kg' => $item->target_weight_kg,
                'rest_seconds' => $item->rest_seconds,
                'superset_group' => $item->superset_group,
            ])->all(),
        ]);
    }

    public function update(RoutineRequest $request, Routine $routine): JsonResponse
    {
        DB::transaction(function () use ($request, $routine) {
            $routine->update($request->safe()->only('name', 'notes'));
            $this->syncItems($routine, $request->validated('items'));
        });

        session()->flash('toast', __('Changes saved.'));

        return response()->json(['id' => $routine->id, 'redirect' => route('routines.show', $routine)]);
    }

    public function duplicate(Routine $routine): RedirectResponse
    {
        $copy = DB::transaction(function () use ($routine) {
            $copy = $routine->replicate(['last_performed_at', 'day_index', 'archived_at']);
            $copy->fill(['name' => __(':name (copy)', ['name' => $routine->name]), 'source' => RoutineSource::Custom])->save();
            foreach ($routine->items as $item) {
                $copy->items()->create($item->replicate(['routine_id'])->toArray());
            }

            return $copy;
        });

        return redirect()->route('custom')->with('toast', __('Workout duplicated: :name', ['name' => $copy->name]));
    }

    public function destroy(Routine $routine): RedirectResponse
    {
        $plan = $routine->source === RoutineSource::Plan;
        $routine->delete();

        return redirect()->route($plan ? 'training' : 'custom')->with('toast', __('Workout deleted.'));
    }

    private function syncItems(Routine $routine, array $items): void
    {
        $routine->items()->delete();
        foreach (array_values($items) as $i => $item) {
            $routine->items()->create([
                'exercise_id' => $item['exercise_id'],
                'sort_order' => $i,
                'target_sets' => $item['target_sets'],
                'target_reps' => empty($item['target_seconds']) ? ($item['target_reps'] ?? null) : null,
                'target_seconds' => $item['target_seconds'] ?? null,
                'target_distance_m' => $item['target_distance_m'] ?? null,
                'target_weight_kg' => $item['target_weight_kg'] ?? null,
                'rest_seconds' => $item['rest_seconds'],
                'superset_group' => $item['superset_group'] ?? null,
            ]);
        }
    }
}
