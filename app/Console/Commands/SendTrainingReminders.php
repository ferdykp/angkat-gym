<?php

namespace App\Console\Commands;

use App\Enums\WorkoutStatus;
use App\Models\UserProfile;
use App\Models\Workout;
use App\Services\PushNotifier;
use App\Support\Clock;
use Illuminate\Console\Command;

/**
 * Runs every minute (routes/console.php). Within the hour after a profile's reminder time, on one of its
 * training days, it pushes once unless a workout was already finished that day.
 */
class SendTrainingReminders extends Command
{
    protected $signature = 'push:reminders';

    protected $description = 'Push the daily training reminder to users whose reminder time has come';

    public function handle(PushNotifier $push): int
    {
        if (! $push->enabled()) {
            return self::SUCCESS;
        }
        // shortcut: loads every profile with a reminder each minute; filter by a stored UTC time once there are many users.
        $profiles = UserProfile::withoutGlobalScopes()->whereNotNull('reminder_time')->with('user')->get();

        foreach ($profiles as $profile) {
            // No one is signed in here, so the user-scoped profile relation would come back empty.
            $user = $profile->user->setRelation('profile', $profile);
            $now = Clock::now($user);
            $at = $now->copy()->setTimeFromTimeString($profile->reminder_time);
            $today = $now->toDateString();
            $days = $profile->training_days ?? [];

            if ($now->lt($at) || $now->gte($at->copy()->addHour()) || $profile->reminded_on?->toDateString() === $today
                || ($days && ! in_array($now->dayOfWeek, $days, true))) {
                continue;
            }
            $profile->update(['reminded_on' => $today]);

            $trained = Workout::withoutGlobalScopes()->where('user_id', $user->id)->where('status', WorkoutStatus::Finished)
                ->where('finished_at', '>=', Clock::db($now->copy()->startOfDay()))->exists();
            if (! $trained) {
                app()->setLocale($profile->locale ?? 'en');
                $push->send($user, ['title' => __('Time to train'), 'body' => __('Today is a training day. Tap to start.'), 'tag' => 'reminder', 'url' => '/training?start=1']);
            }
        }

        return self::SUCCESS;
    }
}
