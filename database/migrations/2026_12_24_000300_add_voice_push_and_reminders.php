<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spoken rest countdown, Web Push subscriptions (one row per browser) and a daily
 * training reminder at a local time on the profile's training days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_profiles', function (Blueprint $table) {
            $table->boolean('voice_enabled')->default(false);
            $table->time('reminder_time')->nullable();
            $table->date('reminded_on')->nullable(); // local date of the last reminder sent
        });

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('endpoint', 500)->unique();
            $table->string('p256dh');
            $table->string('auth');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
        Schema::table('user_profiles', fn (Blueprint $table) => $table->dropColumn(['voice_enabled', 'reminder_time', 'reminded_on']));
    }
};
