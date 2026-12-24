<?php

namespace App\Http\Controllers;

use App\Enums\RoutineSource;
use App\Enums\WorkoutStatus;
use App\Models\Routine;
use App\Models\Workout;
use App\Services\EnergyCalculator;
use App\Services\WorkoutStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrainingController extends Controller
{
    public function index(Request $request, WorkoutStats $stats, EnergyCalculator $energy): View
    {
        $user = $request->user();
        $plan = Routine::active()->where('source', RoutineSource::Plan)->orderBy('day_index')
            ->with('items.exercise.muscles')->get();

        // Suggest the day after the most recently performed one.
        $last = $plan->filter->last_performed_at->sortByDesc('last_performed_at')->first();
        $next = $last ? $plan->first(fn ($r) => $r->day_index > $last->day_index) ?? $plan->first() : $plan->first();

        $fatigue = $stats->recovery($user);

        return view('training.index', [
            'recovery' => $fatigue,
            // Only worth a card when something was trained in the last 72 h.
            'suggested' => $fatigue ? $stats->suggestedRoutine($user, $fatigue) : null,
            'muscleLabels' => $fatigue ? $stats->muscleLabels() : [],
            'nutrition' => $energy->plan($user),
            'user' => $user,
            'plan' => $plan,
            'next' => $next,
            'week' => $stats->week($user),
            'weekly' => $stats->weekly($user),
            'records' => $stats->recentRecords($user)->count(),
            'open' => Workout::whereIn('status', [WorkoutStatus::Active, WorkoutStatus::Paused])->latest('updated_at')->first(),
        ]);
    }
}
