<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Datetimes are stored in app.timezone; "today", weeks, the calendar and displayed times use the user's zone.
 * Query bindings ignore a Carbon's timezone, so local boundaries go back through db() before a where().
 */
final class Clock
{
    public static function tz(?User $user = null): string
    {
        return ($user ?? Auth::user())?->profile?->timezone ?? config('app.timezone');
    }

    public static function now(?User $user = null): Carbon
    {
        return Carbon::now(self::tz($user));
    }

    /** A stored instant shown in the user's zone. */
    public static function local(?CarbonInterface $date, ?User $user = null): ?CarbonInterface
    {
        return $date?->copy()->setTimezone(self::tz($user));
    }

    /** A local boundary converted to the storage zone, for query bindings. */
    public static function db(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->setTimezone(config('app.timezone'));
    }
}
