<?php

namespace App\Services;

use App\Enums\Goal;
use App\Enums\SetType;
use App\Models\BodyMeasurement;
use App\Models\User;
use App\Models\Workout;
use App\Support\Clock;
use App\Support\Units;
use Illuminate\Support\Carbon;

/**
 * Energy estimates: kcal burned per workout (MET × body weight × time) and a daily calorie/macro
 * target (Mifflin-St Jeor BMR × activity, adjusted for the goal). Estimates only, shown as such.
 */
class EnergyCalculator
{
    public const KCAL_PER_KG = 7700; // ≈ energy in 1 kg of body fat

    /** Compendium of Physical Activities: resistance training light / moderate / vigorous, and general cardio. */
    public const MET_LIGHT = 3.5;

    public const MET_MODERATE = 5.0;

    public const MET_VIGOROUS = 6.0;

    public const MET_CARDIO = 7.0;

    /** Food comparisons for the summary, largest first: [translation key, kcal]. */
    public const FOODS = [['slice of pizza|slices of pizza', 285], ['bowl of rice|bowls of rice', 205], ['banana|bananas', 105], ['egg|eggs', 78]];

    /** Newest logged body weight, else the profile's, else 70 kg. */
    public function bodyWeight(User $user): float
    {
        $logged = BodyMeasurement::withoutGlobalScopes()->where('user_id', $user->id)->latest('measured_on')->value('weight_kg');

        return (float) ($logged ?? $user->profile?->weight_kg ?? 70);
    }

    /**
     * Cardio sets (with a distance) burn at MET_CARDIO for their own time; the rest of the session
     * at a strength MET picked from work density (working sets per minute).
     */
    public function workoutKcal(Workout $workout, float $kg): int
    {
        $seconds = (int) $workout->duration_seconds;
        if ($seconds <= 0 || $kg <= 0) {
            return 0;
        }
        $done = $workout->sets->where('is_completed', true);
        $cardio = min($seconds, (int) $done->filter(fn ($s) => $s->distance_m > 0)->sum('duration_seconds'));
        $strength = $seconds - $cardio;
        $working = $done->filter(fn ($s) => $s->set_type !== SetType::Warmup && ! ($s->distance_m > 0))->count();
        $density = $strength > 0 ? $working / ($strength / 60) : 0;
        $met = $density >= 0.3 ? self::MET_VIGOROUS : ($density >= 0.15 ? self::MET_MODERATE : self::MET_LIGHT);

        return (int) round($kg * ($met * $strength + self::MET_CARDIO * $cardio) / 3600);
    }

    /** "1.5 slices of pizza": the largest food that fits at least once, in halves. */
    public function foodEquivalent(int $kcal): ?string
    {
        [$key, $per] = collect(self::FOODS)->first(fn ($food) => $kcal >= $food[1]) ?? [null, 0];
        if (! $key) {
            return null;
        }
        $n = round($kcal / $per * 2) / 2;

        return Units::number($n, fmod($n, 1) ? 1 : 0).' '.trans_choice($key, $n > 1 ? 2 : 1);
    }

    /**
     * Daily target from the profile, or null when age, height or gender is missing.
     *
     * @return array{kg: float, age: int, bmr: int, activity: float, tdee: int, adjust: int, target: int, protein: int, fat: int, carbs: int, water_ml: int, weekly_kg: float, eta: ?Carbon, floor: bool}|null
     */
    public function plan(User $user): ?array
    {
        $p = $user->profile;
        if (! $p?->height_cm || ! $p->birth_year || ! $p->gender) {
            return null;
        }
        $kg = $this->bodyWeight($user);
        $age = max(14, Clock::now($user)->year - $p->birth_year);
        $bmr = 10 * $kg + 6.25 * $p->height_cm - 5 * $age + match ($p->gender) {
            'male' => 5,
            'female' => -161,
            default => -78, // midpoint when gender is "other"
        };
        $activity = match (true) {
            $p->days_per_week <= 2 => 1.375,
            $p->days_per_week <= 4 => 1.55,
            default => 1.725,
        };
        $tdee = $bmr * $activity;
        $adjust = match ($p->goal) {
            Goal::LoseFat => -min(500, (int) round($tdee * 0.2, -1)),
            Goal::BuildMuscle => 300,
            Goal::GetStronger => 200,
            default => 0,
        };
        // Never suggest less than a commonly cited safe minimum without supervision.
        $min = $p->gender === 'female' ? 1200 : 1500;
        $target = max($min, (int) round($tdee + $adjust, -1));
        $floor = $target === $min && $tdee + $adjust < $min;
        $adjust = $target - (int) round($tdee);

        $protein = (int) round($kg * match ($p->goal) {
            Goal::LoseFat => 2.2,
            Goal::BuildMuscle => 2.0,
            Goal::GetStronger => 1.8,
            default => 1.6,
        });
        $fat = (int) round(max(0.8 * $kg, $target * 0.25 / 9));
        $carbs = (int) max(0, round(($target - $protein * 4 - $fat * 9) / 4));

        $weekly = round($adjust * 7 / self::KCAL_PER_KG, 2);
        $eta = null;
        $gap = $p->target_weight_kg ? $p->target_weight_kg - $kg : 0;
        if ($gap && $weekly && ($gap > 0) === ($weekly > 0)) {
            $eta = Clock::now($user)->addDays((int) ceil(abs($gap / $weekly) * 7))->startOfDay();
        }

        return [
            'kg' => $kg, 'age' => $age, 'bmr' => (int) round($bmr), 'activity' => $activity, 'tdee' => (int) round($tdee),
            'adjust' => $adjust, 'target' => $target, 'protein' => $protein, 'fat' => $fat, 'carbs' => $carbs,
            'water_ml' => (int) round(35 * $kg, -2), 'weekly_kg' => $weekly, 'eta' => $eta, 'floor' => $floor,
        ];
    }
}
