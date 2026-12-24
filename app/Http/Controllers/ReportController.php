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

        return view('report.index', [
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
}
