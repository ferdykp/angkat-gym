<?php

namespace App\Providers;

use App\Enums\WorkoutStatus;
use App\Models\Routine;
use App\Models\Workout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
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
        // Every set change syncs, so the per-user budget is generous; CSV import parses up to 10 MB per call.
        RateLimiter::for('app', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('import', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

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
