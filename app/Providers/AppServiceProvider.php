<?php

namespace App\Providers;

use App\Enums\WorkoutStatus;
use App\Models\Routine;
use App\Models\Workout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Global Start sheet (tab bar): every routine the user can start, plus an open session.
        View::composer('partials.start-sheet', function ($view) {
            $view->with([
                'startRoutines' => Routine::active()->withCount('items')->orderByDesc('source')->orderBy('day_index')->latest('updated_at')
                    ->get(['id', 'name', 'source', 'day_index']),
                'startOpen' => Workout::whereIn('status', [WorkoutStatus::Active, WorkoutStatus::Paused])->latest('updated_at')->first(['client_uuid', 'name', 'status']),
            ]);
        });

        // Surface N+1 queries during development and tests.
        Model::preventLazyLoading(! $this->app->isProduction());
        Carbon::setLocale(config('app.locale'));
    }
}
