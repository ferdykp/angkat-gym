<?php

use App\Models\PersonalRecord;
use App\Models\User;
use App\Services\PersonalRecordDetector;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every time a record was set (personal_records keeps only the current best), so recaps can count
 * the records of a month even after they were beaten. Backfilled by replaying each user's history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_record_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->decimal('value', 10, 2);
            $table->timestamp('achieved_at');
            $table->index(['user_id', 'achieved_at']);
        });

        $ids = PersonalRecord::withoutGlobalScopes()->get(['user_id', 'exercise_id'])->groupBy('user_id');
        foreach (User::whereIn('id', $ids->keys())->get() as $user) {
            app(PersonalRecordDetector::class)->rebuild($user, $ids[$user->id]->pluck('exercise_id')->unique());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_record_history');
    }
};
