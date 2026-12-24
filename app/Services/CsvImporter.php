<?php

namespace App\Services;

use App\Enums\SetType;
use App\Enums\TrackingType;
use App\Enums\WorkoutStatus;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Support\Clock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Reads Hevy / Strong CSV exports (and our own export, which uses the Hevy layout)
 * into a neutral structure, then stores them as finished workouts. Re-importing the
 * same file is a no-op thanks to deterministic client_uuids.
 */
class CsvImporter
{
    public const EXPORT_HEADER = ['title', 'start_time', 'end_time', 'description', 'exercise_title', 'superset_id', 'exercise_notes', 'set_index', 'set_type', 'weight_kg', 'reps', 'distance_km', 'duration_seconds', 'rpe'];

    public function __construct(private PersonalRecordDetector $records, private WorkoutStats $stats, private EnergyCalculator $energy) {}

    /** @return array{format: string, workouts: list<array>} */
    public function parse(string $path, string $unit = 'kg'): array
    {
        $handle = fopen($path, 'r');
        $first = fgets($handle);
        if ($first === false) {
            throw new RuntimeException(__('The file is empty.'));
        }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($h) => Str::lower(trim($h)), str_getcsv($first, $delimiter, '"', ''));

        $format = match (true) {
            in_array('exercise_title', $header) && in_array('start_time', $header) => 'hevy',
            in_array('exercise name', $header) && in_array('date', $header) => 'strong',
            default => throw new RuntimeException(__('CSV format not recognised. Use an export from Hevy, Strong or Angkat.')),
        };

        $workouts = [];
        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if (count($row) < count($header)) {
                continue;
            }
            $r = array_combine($header, array_slice($row, 0, count($header)));
            $parsed = $format === 'hevy' ? $this->hevyRow($r, $unit) : $this->strongRow($r, $unit);
            if (! $parsed) {
                continue;
            }
            [$key, $workout, $exercise, $set] = $parsed;
            $workouts[$key] ??= $workout + ['exercises' => []];
            $workouts[$key]['exercises'][$exercise] ??= ['name' => $exercise, 'sets' => []];
            $workouts[$key]['exercises'][$exercise]['sets'][] = $set;
        }
        fclose($handle);

        $workouts = array_values(array_map(function ($w) {
            $w['exercises'] = array_values($w['exercises']);

            return $w;
        }, $workouts));
        usort($workouts, fn ($a, $b) => strcmp($a['started_at'], $b['started_at']));

        return ['format' => $format, 'workouts' => $workouts];
    }

    /** Maps exercise names to visible exercises; unknown names become new custom exercises on import. */
    public function matchExercises(User $user, array $workouts): array
    {
        $index = Exercise::withoutGlobalScopes()->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->get(['id', 'name', 'user_id'])->sortBy(fn ($e) => $e->user_id ? 0 : 1) // prefer the user's own on clashes
            ->mapWithKeys(fn ($e) => [self::normalize($e->name) => $e->id])->all();

        $names = collect($workouts)->flatMap(fn ($w) => collect($w['exercises'])->pluck('name'))->unique()->values();

        return $names->mapWithKeys(fn ($name) => [$name => $index[self::normalize($name)] ?? null])->all();
    }

    /** @return array{workouts: int, skipped: int, exercises_created: int} */
    public function import(User $user, array $workouts): array
    {
        $matches = $this->matchExercises($user, $workouts);
        $created = 0;
        $imported = 0;
        $skipped = 0;
        $touched = [];

        DB::transaction(function () use ($user, $workouts, &$matches, &$created, &$imported, &$skipped, &$touched) {
            foreach ($workouts as $w) {
                $uuid = self::uuidFor($user->id, $w['title'], $w['started_at']);
                if (Workout::withoutGlobalScopes()->where('client_uuid', $uuid)->exists()) {
                    $skipped++;

                    continue;
                }

                $workout = new Workout([
                    'client_uuid' => $uuid,
                    'name' => Str::limit($w['title'] ?: __('Training'), 77),
                    'status' => WorkoutStatus::Finished,
                    'started_at' => $w['started_at'],
                    'finished_at' => $w['finished_at'],
                    'duration_seconds' => $w['duration_seconds'],
                ]);
                $workout->user_id = $user->id;
                $workout->save();

                $volume = 0;
                $count = 0;
                foreach ($w['exercises'] as $position => $exercise) {
                    if (! $matches[$exercise['name']]) {
                        $matches[$exercise['name']] = $this->createExercise($user, $exercise)->id;
                        $created++;
                    }
                    $exerciseId = $matches[$exercise['name']];
                    $touched[$exerciseId] = true;
                    foreach ($exercise['sets'] as $i => $set) {
                        $workout->sets()->create($set + ['exercise_id' => $exerciseId, 'exercise_position' => $position, 'position' => $i, 'is_completed' => true, 'completed_at' => $w['finished_at']]);
                        if ($set['set_type'] !== SetType::Warmup->value) {
                            $volume += max(0, $set['weight_kg'] ?? 0) * ($set['reps'] ?? 0);
                            $count++;
                        }
                    }
                }
                $workout->update(['total_volume_kg' => round($volume, 2), 'total_sets' => $count]);
                $workout->update(['calories_kcal' => $this->energy->workoutKcal($workout->load('sets'), $kg ??= $this->energy->bodyWeight($user))]);
                $imported++;
            }
        });

        $this->records->rebuild($user, array_keys($touched));
        $this->stats->flush($user->id);

        return ['workouts' => $imported, 'skipped' => $skipped, 'exercises_created' => $created];
    }

    public static function normalize(string $name): string
    {
        // "Bench Press (Barbell)" and "Bench Press · Barbell" both become "bench press barbell".
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($name))));
    }

    public static function uuidFor(int $userId, string $title, string $startedAt): string
    {
        $hash = md5("import|{$userId}|{$title}|{$startedAt}");

        return substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-4'.substr($hash, 13, 3).'-a'.substr($hash, 17, 3).'-'.substr($hash, 20, 12);
    }

    private function hevyRow(array $r, string $unit): ?array
    {
        $start = self::date($r['start_time'] ?? '');
        if (! $start || ! trim($r['exercise_title'] ?? '')) {
            return null;
        }
        $end = self::date($r['end_time'] ?? '') ?? $start->copy();
        $weight = isset($r['weight_kg']) ? self::num($r['weight_kg']) : (isset($r['weight_lbs']) ? self::lbs(self::num($r['weight_lbs'])) : null);

        return [
            $start->toIso8601String().'|'.$r['title'],
            ['title' => $r['title'], 'started_at' => $start->toDateTimeString(), 'finished_at' => $end->toDateTimeString(), 'duration_seconds' => max(0, (int) $start->diffInSeconds($end))],
            trim($r['exercise_title']),
            $this->set($r['set_type'] ?? 'normal', $weight, $r['reps'] ?? null, $r['duration_seconds'] ?? null,
                isset($r['distance_km']) ? self::num($r['distance_km']) * 1000 : (isset($r['distance_miles']) ? self::num($r['distance_miles']) * 1609.344 : null)),
        ];
    }

    private function strongRow(array $r, string $unit): ?array
    {
        $start = self::date($r['date'] ?? '');
        if (! $start || ! trim($r['exercise name'] ?? '')) {
            return null;
        }
        $duration = self::strongDuration($r['duration'] ?? $r['workout duration'] ?? '');
        $weight = self::num($r['weight'] ?? '');
        $rowUnit = Str::lower($r['weight unit'] ?? $unit);
        $order = Str::upper(trim($r['set order'] ?? ''));

        return [
            $start->toIso8601String().'|'.$r['workout name'],
            ['title' => $r['workout name'] ?? '', 'started_at' => $start->toDateTimeString(), 'finished_at' => $start->copy()->addSeconds($duration)->toDateTimeString(), 'duration_seconds' => $duration],
            trim($r['exercise name']),
            $this->set(['W' => 'warmup', 'D' => 'drop', 'F' => 'failure'][$order] ?? 'normal', $rowUnit === 'lbs' ? self::lbs($weight) : $weight, $r['reps'] ?? null, $r['seconds'] ?? null,
                self::num($r['distance'] ?? '') * (['mi' => 1609.344, 'm' => 1][Str::lower($r['distance unit'] ?? '')] ?? 1000)),
        ];
    }

    private function set(string $type, ?float $weight, $reps, $seconds, ?float $meters = null): array
    {
        $type = ['dropset' => 'drop', 'warm_up' => 'warmup'][$type] ?? $type;

        return [
            'set_type' => SetType::tryFrom($type)?->value ?? SetType::Normal->value,
            'weight_kg' => $weight ? round($weight, 2) : null,
            'reps' => is_numeric($reps) && $reps > 0 ? (int) $reps : null,
            'duration_seconds' => is_numeric($seconds) && $seconds > 0 ? (int) $seconds : null,
            'distance_m' => $meters > 0 ? (int) round($meters) : null,
        ];
    }

    private function createExercise(User $user, array $exercise): Exercise
    {
        $sets = collect($exercise['sets']);

        return $user->customExercises()->create([
            'name' => Str::limit($exercise['name'], 117),
            'category' => 'strength',
            'tracking_type' => match (true) {
                $sets->contains(fn ($s) => $s['distance_m']) => TrackingType::DistanceDuration,
                $sets->contains(fn ($s) => $s['weight_kg']) => TrackingType::WeightReps,
                $sets->contains(fn ($s) => $s['reps']) => TrackingType::BodyweightReps,
                default => TrackingType::Duration,
            },
            'instructions' => [],
        ]);
    }

    private static function date(string $value): ?Carbon
    {
        $value = trim(str_replace(',', '', $value));

        // Exported times are the user's wall clock; store them in the app zone like every other datetime.
        return $value === '' ? null : rescue(fn () => Carbon::parse($value, Clock::tz())->setTimezone(config('app.timezone')), null, false);
    }

    private static function num(?string $value): ?float
    {
        $value = str_replace(',', '.', trim((string) $value));

        return is_numeric($value) ? (float) $value : null;
    }

    private static function lbs(?float $value): ?float
    {
        return $value === null ? null : $value / 2.20462;
    }

    /** "1h 5m", "45m", "3900" (seconds) -> seconds. */
    private static function strongDuration(string $value): int
    {
        if (is_numeric($value)) {
            return (int) $value;
        }
        preg_match('/(?:(\d+)\s*h)?\s*(?:(\d+)\s*m)?\s*(?:(\d+)\s*s)?/i', $value, $m);

        return ((int) ($m[1] ?? 0)) * 3600 + ((int) ($m[2] ?? 0)) * 60 + (int) ($m[3] ?? 0);
    }
}
