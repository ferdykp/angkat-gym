<?php

use App\Http\Controllers\BodyMeasurementController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\NutritionController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoutineController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\WorkoutController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/training');
Route::view('/offline', 'offline')->name('offline');
// Served from the root so the service worker controls the whole app.
Route::get('/sw.js', fn () => response()->file(public_path('build/sw.js'), [
    'Content-Type' => 'application/javascript',
    'Cache-Control' => 'no-cache',
]))->name('sw');

Route::middleware(['auth', 'throttle:app'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::middleware('onboarded')->group(function () {
        Route::get('/onboarding/result', [OnboardingController::class, 'result'])->name('onboarding.result');

        // Training
        Route::get('/training', [TrainingController::class, 'index'])->name('training');

        // Custom routines
        Route::get('/custom', [RoutineController::class, 'index'])->name('custom');
        Route::get('/routines/create', [RoutineController::class, 'create'])->name('custom.create');
        Route::post('/routines', [RoutineController::class, 'store'])->name('routines.store');
        Route::get('/routines/{routine}', [RoutineController::class, 'show'])->name('routines.show');
        Route::get('/routines/{routine}/edit', [RoutineController::class, 'edit'])->name('custom.edit');
        Route::put('/routines/{routine}', [RoutineController::class, 'update'])->name('routines.update');
        Route::post('/routines/{routine}/duplicate', [RoutineController::class, 'duplicate'])->name('routines.duplicate');
        Route::delete('/routines/{routine}', [RoutineController::class, 'destroy'])->name('routines.destroy');

        // Exercises
        Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises');
        Route::get('/api/exercises', [ExerciseController::class, 'search'])->name('exercises.search');
        Route::get('/exercises/create', [ExerciseController::class, 'create'])->name('exercises.create');
        Route::post('/exercises', [ExerciseController::class, 'store'])->name('exercises.store');
        Route::get('/exercises/{exercise}', [ExerciseController::class, 'show'])->name('exercises.show');
        Route::get('/api/exercises/{exercise}/history', [ExerciseController::class, 'history'])->name('exercises.history');
        Route::get('/exercises/{exercise}/edit', [ExerciseController::class, 'edit'])->name('exercises.edit');
        Route::put('/exercises/{exercise}', [ExerciseController::class, 'update'])->name('exercises.update');
        Route::delete('/exercises/{exercise}', [ExerciseController::class, 'destroy'])->name('exercises.destroy');

        // Workout session
        Route::get('/session', [WorkoutController::class, 'session'])->name('workouts.session');
        Route::post('/workouts', [WorkoutController::class, 'store'])->name('workouts.store');
        Route::get('/api/workouts/{uuid}', [WorkoutController::class, 'state'])->whereUuid('uuid')->name('workouts.state');
        Route::put('/workouts/{uuid}/sync', [WorkoutController::class, 'sync'])->whereUuid('uuid')->name('workouts.sync');
        Route::delete('/workouts/{uuid}', [WorkoutController::class, 'destroy'])->whereUuid('uuid')->name('workouts.destroy');
        Route::get('/workouts/{workout}', [WorkoutController::class, 'show'])->name('workouts.show');
        Route::post('/profile/guide-seen', [WorkoutController::class, 'guideSeen'])->name('workouts.guide-seen');

        // Report
        Route::get('/report', [ReportController::class, 'index'])->name('report');
        Route::get('/report/recap', [ReportController::class, 'recap'])->name('report.recap');
        Route::post('/body-measurements', [BodyMeasurementController::class, 'store'])->name('body-measurements.store');

        // Me
        Route::get('/me', [MeController::class, 'index'])->name('me');
        Route::get('/nutrition', [NutritionController::class, 'index'])->name('nutrition');
        Route::get('/me/profile', [MeController::class, 'editProfile'])->name('me.profile');
        Route::put('/me/profile', [MeController::class, 'updateProfile'])->name('me.profile.update');
        Route::post('/me/plan', [MeController::class, 'regeneratePlan'])->name('me.plan.regenerate');
        Route::put('/me/settings', [MeController::class, 'updateSettings'])->name('me.settings');
        Route::delete('/me/account', [MeController::class, 'destroy'])->name('me.destroy');
        Route::post('/push/subscriptions', [PushController::class, 'subscribe'])->name('push.subscribe');
        Route::delete('/push/subscriptions', [PushController::class, 'unsubscribe'])->name('push.unsubscribe');
        Route::post('/push/rest', [PushController::class, 'scheduleRest'])->name('push.rest');
        Route::delete('/push/rest', [PushController::class, 'cancelRest'])->name('push.rest.cancel');
        Route::get('/me/export', [DataController::class, 'export'])->name('me.export');
        Route::middleware('throttle:import')->group(function () {
            Route::post('/me/import', [DataController::class, 'preview'])->name('me.import.preview');
            Route::post('/me/import/confirm', [DataController::class, 'import'])->name('me.import');
        });
    });
});
