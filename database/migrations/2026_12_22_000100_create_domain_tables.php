<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('gender', 16)->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->decimal('height_cm', 5, 1)->nullable();
            $table->decimal('weight_kg', 5, 1)->nullable();
            $table->decimal('target_weight_kg', 5, 1)->nullable();
            $table->string('goal', 24);
            $table->string('experience', 16);
            $table->string('equipment_level', 16);
            $table->json('focus_areas')->nullable();
            $table->unsignedTinyInteger('days_per_week')->default(3);
            $table->json('training_days')->nullable();
            $table->unsignedSmallInteger('session_minutes')->default(60);
            $table->decimal('bench_1rm', 6, 1)->nullable();
            $table->decimal('squat_1rm', 6, 1)->nullable();
            $table->decimal('deadlift_1rm', 6, 1)->nullable();
            $table->json('limitations')->nullable();
            $table->json('motivations')->nullable();
            $table->string('weight_unit', 4)->default('kg');
            $table->string('length_unit', 4)->default('cm');
            $table->unsignedSmallInteger('default_rest_seconds')->default(90);
            $table->boolean('sound_enabled')->default(true);
            $table->boolean('vibration_enabled')->default(true);
            $table->unsignedTinyInteger('week_starts_on')->default(1); // 0 = Sunday, 1 = Monday
            $table->string('theme', 8)->default('system');
            $table->string('locale', 5)->default('id');
            $table->boolean('has_seen_workout_guide')->default(false);
            $table->timestamps();
        });

        Schema::create('muscles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 32)->unique();
            $table->string('name', 48);
            $table->string('name_id', 48);
            $table->string('body_side', 8);
            $table->string('group', 16);
        });

        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source_id')->nullable()->unique();
            $table->string('name');
            $table->string('equipment', 24)->nullable();
            $table->string('mechanic', 16)->nullable();
            $table->string('force', 16)->nullable();
            $table->string('level', 16)->nullable();
            $table->string('category', 32)->nullable();
            $table->string('tracking_type', 24);
            $table->json('instructions')->nullable();
            $table->json('images')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'name']);
        });

        Schema::create('exercise_muscle', function (Blueprint $table) {
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('muscle_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16);
            $table->primary(['exercise_id', 'muscle_id']);
        });

        Schema::create('routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('source', 16);
            $table->unsignedTinyInteger('day_index')->nullable();
            $table->string('split', 24)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('last_performed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'source', 'archived_at']);
        });

        Schema::create('routine_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('routine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedTinyInteger('target_sets')->default(3);
            $table->unsignedSmallInteger('target_reps')->nullable();
            $table->unsignedSmallInteger('target_seconds')->nullable();
            $table->decimal('target_weight_kg', 6, 2)->nullable();
            $table->unsignedSmallInteger('rest_seconds')->default(90);
            $table->unsignedTinyInteger('superset_group')->nullable();
            $table->index(['routine_id', 'sort_order']);
        });

        Schema::create('workouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('routine_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('client_uuid')->unique();
            $table->string('name');
            $table->string('status', 16);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->decimal('total_volume_kg', 10, 2)->default(0);
            $table->unsignedSmallInteger('total_sets')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'finished_at']);
        });

        Schema::create('workout_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('exercise_position');
            $table->unsignedSmallInteger('position');
            $table->string('set_type', 16)->default('normal');
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->unsignedSmallInteger('reps')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->index(['exercise_id', 'workout_id']);
        });

        Schema::create('personal_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workout_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 16);
            $table->decimal('value', 10, 2);
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->unsignedSmallInteger('reps')->nullable();
            $table->timestamp('achieved_at');
            $table->timestamps();
            $table->unique(['user_id', 'exercise_id', 'type']);
            $table->index(['user_id', 'achieved_at']);
        });

        Schema::create('body_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('measured_on');
            $table->decimal('weight_kg', 5, 1);
            $table->timestamps();
            $table->unique(['user_id', 'measured_on']);
        });
    }

    public function down(): void
    {
        foreach (['body_measurements', 'personal_records', 'workout_sets', 'workouts', 'routine_items',
            'routines', 'exercise_muscle', 'exercises', 'muscles', 'user_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
