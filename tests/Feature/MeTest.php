<?php

use App\Enums\RoutineSource;
use App\Enums\TrackingType;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutSet;
use App\Services\CsvImporter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = onboardedUser();
});

it('renders the Me pages', function () {
    $this->actingAs($this->user);
    $this->get('/me')->assertOk()->assertSee($this->user->email);
    $this->get('/me/profile')->assertOk();
});

it('updates settings and switches language', function () {
    $this->actingAs($this->user)->put('/me/settings', ['weight_unit' => 'lbs', 'theme' => 'dark', 'sound_enabled' => '0', 'default_rest_seconds' => 120])->assertRedirect();
    expect($this->user->profile->fresh())->weight_unit->toBe('lbs')->theme->toBe('dark')->sound_enabled->toBeFalse()->default_rest_seconds->toBe(120);

    $this->put('/me/settings', ['locale' => 'id']);
    $this->get('/me')->assertSee('Pengaturan umum');

    $this->put('/me/settings', ['theme' => 'neon'])->assertSessionHasErrors('theme');
});

it('updates the profile in display units', function () {
    $this->user->profile->update(['weight_unit' => 'lbs']);

    $this->actingAs($this->user)->put('/me/profile', [
        'display_weight_unit' => 'lbs', 'display_length_unit' => 'cm',
        'gender' => 'male', 'goal' => 'get_stronger', 'experience' => 'advanced', 'birth_year' => 1990,
        'height_cm' => 180, 'weight_kg' => 198.4, 'equipment_level' => 'gym', 'days_per_week' => 5, 'session_minutes' => 90,
    ])->assertRedirect('/me');

    expect($this->user->profile->fresh())->weight_kg->toBe(90.0)->goal->value->toBe('get_stronger')->bench_1rm->toBe(80.0);
});

it('regenerates the plan and archives the old one', function () {
    $old = Routine::factory()->for($this->user)->create(['source' => RoutineSource::Plan]);

    $this->actingAs($this->user)->post('/me/plan')->assertRedirect('/onboarding/result');

    expect($old->fresh()->archived_at)->not->toBeNull();
});

it('requires typing DELETE and the password to delete the account', function () {
    $this->user->forceFill(['password' => Hash::make('secret-pass')])->save();
    Workout::factory()->for($this->user)->create();

    $this->actingAs($this->user)->delete('/me/account', ['confirmation' => 'delete', 'password' => 'secret-pass'])->assertSessionHasErrorsIn('deleteAccount', 'confirmation');
    $this->delete('/me/account', ['confirmation' => 'DELETE', 'password' => 'wrong'])->assertSessionHasErrorsIn('deleteAccount', 'password');

    $this->delete('/me/account', ['confirmation' => 'DELETE', 'password' => 'secret-pass'])->assertRedirect('/login');
    $this->assertGuest();
    expect(User::find($this->user->id))->toBeNull()->and(Workout::withoutGlobalScopes()->count())->toBe(0);
});

it('exports CSV and re-imports it idempotently with preview', function () {
    $bench = Exercise::factory()->create(['name' => 'Bench Press · Barbell']);
    $this->actingAs($this->user)->putJson('/workouts/'.Str::uuid().'/sync', [
        'name' => 'Push', 'status' => 'finished', 'started_at' => '2026-12-01T10:00:00+00:00', 'finished_at' => '2026-12-01T11:00:00+00:00', 'elapsed_seconds' => 3600,
        'exercises' => [['exercise_id' => $bench->id, 'sets' => [['weight_kg' => 60, 'reps' => 10, 'is_completed' => true], ['weight_kg' => 20, 'reps' => 10, 'set_type' => 'warmup', 'is_completed' => true]]]],
    ])->assertOk();

    $csv = $this->get('/me/export')->assertOk()->streamedContent();
    expect($csv)->toContain('exercise_title')->toContain('Bench Press · Barbell');

    // Fresh account imports the file.
    $other = onboardedUser();
    $file = UploadedFile::fake()->createWithContent('export.csv', $csv);
    $preview = $this->actingAs($other)->post('/me/import', ['file' => $file, 'unit' => 'kg'])->assertOk()->assertSee('Import 1 workouts');
    $token = $preview->viewData('token');

    $this->post('/me/import/confirm', ['token' => $token])->assertRedirect('/report');
    $imported = Workout::where('user_id', $other->id)->sole();
    expect($imported->total_volume_kg)->toBe(600.0)->and($imported->sets)->toHaveCount(2);

    // Same file again: skipped.
    $again = $this->post('/me/import', ['file' => UploadedFile::fake()->createWithContent('export.csv', $csv), 'unit' => 'kg'])->viewData('token');
    $this->post('/me/import/confirm', ['token' => $again]);
    expect(Workout::where('user_id', $other->id)->count())->toBe(1);
});

it('imports a Strong CSV, creating unknown exercises as custom', function () {
    $csv = "Date;Workout Name;Duration;Exercise Name;Set Order;Weight;Reps;Distance;Seconds;Notes;Workout Notes;RPE\n"
        ."2026-11-02 07:30:00;Morning;1h 5m;Zercher Squat (Barbell);1;100;5;0;0;;;\n"
        ."2026-11-02 07:30:00;Morning;1h 5m;Zercher Squat (Barbell);2;100;5;0;0;;;\n";

    $token = $this->actingAs($this->user)->post('/me/import', ['file' => UploadedFile::fake()->createWithContent('strong.csv', $csv), 'unit' => 'kg'])
        ->assertOk()->assertSee('Zercher Squat (Barbell)')->viewData('token');
    $this->post('/me/import/confirm', ['token' => $token]);

    $workout = Workout::sole();
    expect($workout->duration_seconds)->toBe(3900)
        ->and($workout->total_volume_kg)->toBe(1000.0)
        ->and(Exercise::where('user_id', $this->user->id)->value('name'))->toBe('Zercher Squat (Barbell)');
});

it('rejects unknown CSV formats', function () {
    $this->actingAs($this->user)->post('/me/import', ['file' => UploadedFile::fake()->createWithContent('x.csv', "a,b\n1,2\n"), 'unit' => 'kg'])
        ->assertSessionHasErrors('file');
});

it('shows translated Fortify status messages and a password visibility toggle', function () {
    $this->actingAs($this->user)->withSession(['status' => 'password-updated'])->get('/me')
        ->assertSee('Password updated.')->assertDontSee('password-updated')
        ->assertSee('Show password');
});

it('stores the device timezone sent by the browser', function () {
    $user = onboardedUser();
    $this->actingAs($user)->putJson('/me/settings', ['timezone' => 'Asia/Calcutta'])->assertNoContent();
    expect($user->profile->fresh()->timezone)->toBe('Asia/Calcutta');

    $this->putJson('/me/settings', ['timezone' => 'Mars/Olympus'])->assertUnprocessable();
});

it('rate limits CSV imports', function () {
    $this->actingAs(onboardedUser());
    foreach (range(1, 10) as $i) {
        $this->post('/me/import')->assertRedirect();
    }
    $this->post('/me/import')->assertTooManyRequests();
});

it('imports Hevy distance as a cardio exercise and exports it back', function () {
    $csv = implode(',', CsvImporter::EXPORT_HEADER)."\n"
        ."Run,2026-11-02 07:00:00,2026-11-02 07:30:00,,Easy Jog,,,0,normal,,,5.2,1800,\n";

    $token = $this->actingAs($this->user)->post('/me/import', ['file' => UploadedFile::fake()->createWithContent('hevy.csv', $csv), 'unit' => 'kg'])
        ->assertOk()->viewData('token');
    $this->post('/me/import/confirm', ['token' => $token]);

    $set = WorkoutSet::sole();
    expect($set->distance_m)->toBe(5200)->and($set->duration_seconds)->toBe(1800)
        ->and(Exercise::where('user_id', $this->user->id)->value('tracking_type'))->toBe(TrackingType::DistanceDuration)
        ->and($this->get('/me/export')->streamedContent())->toContain(',5.2,1800,');
});
