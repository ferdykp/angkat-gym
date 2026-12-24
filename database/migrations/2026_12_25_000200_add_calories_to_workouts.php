<?php

use App\Enums\WorkoutStatus;
use App\Models\User;
use App\Models\Workout;
use App\Services\EnergyCalculator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estimated kcal per finished workout, fixed at finish time (body weight changes later must not
 * rewrite history). Existing workouts are backfilled with the user's current body weight.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workouts', fn (Blueprint $table) => $table->unsignedSmallInteger('calories_kcal')->nullable());

        $energy = app(EnergyCalculator::class);
        foreach (User::with('profile')->get() as $user) {
            $kg = $energy->bodyWeight($user);
            Workout::withoutGlobalScopes()->where('user_id', $user->id)->where('status', WorkoutStatus::Finished)->with('sets')
                ->each(fn (Workout $w) => $w->update(['calories_kcal' => $energy->workoutKcal($w, $kg)]));
        }
    }

    public function down(): void
    {
        Schema::table('workouts', fn (Blueprint $table) => $table->dropColumn('calories_kcal'));
    }
};
