<?php

namespace App\Console\Commands;

use App\Enums\Equipment;
use App\Enums\TrackingType;
use App\Models\Exercise;
use App\Models\Muscle;
use App\Support\Images;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Signature('exercises:import {--path= : Path to free-exercise-db exercises.json} {--images= : Folder with source images} {--dest= : Public image folder}')]
#[Description('Import built-in exercises from free-exercise-db (idempotent)')]
class ImportExercises extends Command
{
    private const EQUIPMENT = [
        'barbell' => Equipment::Barbell,
        'dumbbell' => Equipment::Dumbbell,
        'cable' => Equipment::Cable,
        'machine' => Equipment::Machine,
        'body only' => Equipment::Bodyweight,
        'kettlebells' => Equipment::Kettlebell,
        'bands' => Equipment::Band,
        'e-z curl bar' => Equipment::EzBar,
        'medicine ball' => Equipment::MedicineBall,
        'exercise ball' => Equipment::ExerciseBall,
        'foam roll' => Equipment::FoamRoll,
        'other' => Equipment::Other,
    ];

    /** English label appended to the display name ("Bench Press · Barbell"). */
    private const LABELS = [
        'barbell' => 'Barbell', 'dumbbell' => 'Dumbbell', 'cable' => 'Cable', 'machine' => 'Machine',
        'bodyweight' => 'Bodyweight', 'kettlebell' => 'Kettlebell', 'band' => 'Band', 'ez_bar' => 'EZ Bar',
        'medicine_ball' => 'Medicine Ball', 'exercise_ball' => 'Exercise Ball', 'foam_roll' => 'Foam Roll',
    ];

    public function handle(): int
    {
        $path = $this->option('path') ?: database_path('data/exercises.json');
        $imagesFrom = $this->option('images') ?: database_path('data/exercises');
        $imagesTo = $this->option('dest') ?: public_path('exercise-images');

        if (! File::exists($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $rows = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
        $muscles = Muscle::pluck('id', 'slug');
        if ($muscles->isEmpty()) {
            $this->error('No muscles found. Run the MuscleSeeder first.');

            return self::FAILURE;
        }

        $bar = $this->output->createProgressBar(count($rows));
        foreach ($rows as $row) {
            DB::transaction(fn () => $this->importRow($row, $muscles->all(), $imagesFrom, $imagesTo));
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        $this->info(count($rows).' exercises imported.');

        return self::SUCCESS;
    }

    private function importRow(array $row, array $muscles, string $imagesFrom, string $imagesTo): void
    {
        $equipment = self::EQUIPMENT[$row['equipment'] ?? ''] ?? null;

        $exercise = Exercise::withoutGlobalScopes()->updateOrCreate(['source_id' => $row['id']], [
            'name' => self::displayName($row['name'], $equipment),
            'equipment' => $equipment,
            'mechanic' => $row['mechanic'] ?? null,
            'force' => $row['force'] ?? null,
            'level' => $row['level'] ?? null,
            'category' => $row['category'] ?? null,
            'tracking_type' => self::trackingType($row, $equipment),
            'instructions' => $row['instructions'] ?? [],
            'images' => array_values(array_filter(array_map(
                fn ($image) => $this->copyImage($image, $imagesFrom, $imagesTo), $row['images'] ?? []
            ))),
        ]);

        $sync = [];
        foreach (['secondaryMuscles' => 'secondary', 'primaryMuscles' => 'primary'] as $key => $role) {
            foreach ($row[$key] ?? [] as $name) {
                if ($id = $muscles[Str::slug($name)] ?? null) {
                    $sync[$id] = ['role' => $role];
                }
            }
        }
        $exercise->muscles()->sync($sync);
    }

    public static function displayName(string $name, ?Equipment $equipment): string
    {
        $label = self::LABELS[$equipment?->value] ?? null;
        if (! $label) {
            return $name;
        }

        $stripped = preg_replace('/^(?:'.preg_quote($label, '/').'s?|'.preg_quote(str_replace(' ', '-', $label), '/').')\s+/i', '', $name);
        if ($stripped !== $name) {
            return Str::ucfirst($stripped).' · '.$label;
        }

        return Str::contains($name, explode(' ', $label)[0], true) ? $name : $name.' · '.$label;
    }

    public static function trackingType(array $row, ?Equipment $equipment): TrackingType
    {
        $timed = in_array($row['category'] ?? null, ['cardio', 'stretching'], true)
            || preg_match('/\b(plank|hold|wall sit|isometric)\b/i', $row['name']);

        // Cardio that covers ground (run, row, ride, swim…) also logs distance; in-place moves only time.
        $inPlace = preg_match('/\b(burpee|butt kick|high knee|jumping jack|rope jump|shadow box)/i', $row['name']);

        return match (true) {
            ($row['category'] ?? null) === 'cardio' && ! $inPlace => TrackingType::DistanceDuration,
            (bool) $timed => TrackingType::Duration,
            $equipment === Equipment::Bodyweight || $equipment === null => TrackingType::BodyweightReps,
            default => TrackingType::WeightReps,
        };
    }

    /** Resizes to a 480px WebP plus thumbnail when Imagick exists, else copies. Returns path relative to $imagesTo. */
    private function copyImage(string $image, string $from, string $to): ?string
    {
        $source = $from.'/'.$image;
        $webp = preg_replace('/\.\w+$/', '.webp', $image);

        if (File::exists($to.'/'.$webp)) {
            // Older imports have no thumbnails yet; add them on re-run.
            if (! File::exists($to.'/'.Images::thumbPath($webp))) {
                Images::webp($to.'/'.$webp, $to.'/'.Images::thumbPath($webp), Images::THUMB_WIDTH, 70);
            }

            return $webp;
        }
        if (File::exists($to.'/'.$image)) {
            return $image;
        }
        if (! File::exists($source)) {
            return null;
        }

        File::ensureDirectoryExists(dirname($to.'/'.$image));
        if (Images::webpWithThumb($source, $to.'/'.$webp, Images::FULL_WIDTH)) {
            return $webp;
        }

        File::copy($source, $to.'/'.$image);

        return $image;
    }
}
