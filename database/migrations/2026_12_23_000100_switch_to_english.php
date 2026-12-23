<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * English becomes the app language: new profiles default to "en", existing profiles switch,
 * and names the app generated in Indonesian (plan days, free workout, new routine) are translated.
 * User-typed names are left untouched (only exact generated patterns are rewritten).
 */
return new class extends Migration
{
    private const LABELS = [
        'Seluruh Tubuh A' => 'Full Body A', 'Seluruh Tubuh B' => 'Full Body B', 'Seluruh Tubuh C' => 'Full Body C',
        'Tubuh Atas' => 'Upper Body', 'Tubuh Bawah' => 'Lower Body',
        'Dorong' => 'Push', 'Tarik' => 'Pull', 'Kaki' => 'Legs',
    ];

    public function up(): void
    {
        Schema::table('user_profiles', fn (Blueprint $table) => $table->string('locale', 5)->default('en')->change());
        DB::table('user_profiles')->update(['locale' => 'en']);

        foreach (['routines', 'workouts'] as $table) {
            DB::table($table)->select('id', 'name')->orderBy('id')->each(function ($row) use ($table) {
                $name = self::translate($row->name);
                if ($name !== $row->name) {
                    DB::table($table)->where('id', $row->id)->update(['name' => $name]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('user_profiles', fn (Blueprint $table) => $table->string('locale', 5)->default('id')->change());
    }

    public static function translate(string $name): string
    {
        if (preg_match('/^Hari (\d+) · (.+)$/u', $name, $m) && isset(self::LABELS[$m[2]])) {
            return "Day {$m[1]} · ".self::LABELS[$m[2]];
        }
        if (preg_match('/^Latihan Baru (\d+)$/u', $name, $m)) {
            return "New Workout {$m[1]}";
        }

        return $name === 'Latihan bebas' ? 'Free workout' : $name;
    }
};
