<?php

namespace App\Http\Controllers;

use App\Services\WorkoutStats;
use App\Support\Clock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, WorkoutStats $stats): View
    {
        $user = $request->user();
        // "!" resets the unparsed day to 1, so ?month=2026-02 on the 31st does not overflow into March.
        $month = rescue(fn () => Carbon::createFromFormat('!Y-m', (string) $request->query('month'), Clock::tz()), Clock::now()->startOfMonth(), false);

        $fatigue = $stats->recovery($user);

        return view('report.index', [
            'recovery' => $fatigue,
            'suggested' => $stats->suggestedRoutine($user, $fatigue),
            'targets' => $stats->weeklyTargets($user),
            'plateaus' => $stats->plateaus($user),
            'profile' => $user->profile,
            'totals' => $stats->totals($user),
            'week' => $stats->week($user),
            'muscles7' => $stats->muscleSets($user, 7),
            'muscles30' => $stats->muscleSets($user, 30),
            'intensity7' => $stats->muscleIntensity($user, 7),
            'intensity30' => $stats->muscleIntensity($user, 30),
            'muscleLabels' => $stats->muscleLabels(),
            'weekly' => $stats->weekly($user),
            'bodyWeight' => $stats->bodyWeight($user),
            'records' => $stats->recentRecords($user),
            'exercises' => $stats->loggedExercises($user),
            'month' => $month,
            'calendar' => $stats->calendar($user, $month),
        ]);
    }

    /** Month (?period=2026-12) or year (?period=2026) recap; defaults to the current month. */
    public function recap(Request $request, WorkoutStats $stats): View
    {
        $period = (string) $request->query('period');
        $year = preg_match('/^\d{4}$/', $period) === 1;
        $from = rescue(fn () => Carbon::createFromFormat($year ? '!Y' : '!Y-m', $period, Clock::tz()), Clock::now()->startOfMonth(), false);
        $from = $year ? $from->startOfYear() : $from->startOfMonth();
        $to = $year ? $from->copy()->endOfYear() : $from->copy()->endOfMonth();
        $step = fn (int $n) => ($year ? $from->copy()->addYears($n)->format('Y') : $from->copy()->addMonths($n)->format('Y-m'));

        return view('report.recap', [
            'profile' => $request->user()->profile,
            'year' => $year,
            'from' => $from,
            'recap' => $stats->recap($request->user(), $from, $to),
            'muscleLabels' => $stats->muscleLabels(),
            'prev' => $step(-1),
            'next' => $to->isFuture() ? null : $step(1),
        ]);
    }
}
