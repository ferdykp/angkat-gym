<?php

namespace App\Http\Controllers;

use App\Services\EnergyCalculator;
use App\Services\WorkoutStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NutritionController extends Controller
{
    public function index(Request $request, EnergyCalculator $energy, WorkoutStats $stats): View
    {
        $user = $request->user();

        return view('nutrition.index', [
            'profile' => $user->profile,
            'plan' => $energy->plan($user),
            'burned' => $stats->burned($user),
        ]);
    }
}
