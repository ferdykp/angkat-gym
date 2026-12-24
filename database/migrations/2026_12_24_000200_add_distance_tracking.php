<?php

use App\Console\Commands\ImportExercises;
use App\Enums\TrackingType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Cardio logs distance (meters) next to time; built-in cardio switches to the new tracking type. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workout_sets', fn (Blueprint $table) => $table->unsignedInteger('distance_m')->nullable()->after('duration_seconds'));
        Schema::table('routine_items', fn (Blueprint $table) => $table->unsignedInteger('target_distance_m')->nullable()->after('target_seconds'));

        DB::table('exercises')->whereNull('user_id')->where('category', 'cardio')->get(['id', 'name', 'category'])
            ->each(fn ($e) => DB::table('exercises')->where('id', $e->id)
                ->update(['tracking_type' => ImportExercises::trackingType((array) $e, null)->value]));
    }

    public function down(): void
    {
        DB::table('exercises')->where('tracking_type', TrackingType::DistanceDuration->value)->update(['tracking_type' => TrackingType::Duration->value]);
        Schema::table('workout_sets', fn (Blueprint $table) => $table->dropColumn('distance_m'));
        Schema::table('routine_items', fn (Blueprint $table) => $table->dropColumn('target_distance_m'));
    }
};
