<?php

use App\Models\Routine;
use App\Models\User;

$tabs = ['training', 'custom', 'exercises', 'report', 'me'];

it('redirects guests to login', function (string $tab) {
    $this->get("/{$tab}")->assertRedirect('/login');
})->with($tabs);

it('sends users without a profile to onboarding', function () {
    $this->actingAs(User::factory()->create())->get('/training')->assertRedirect('/onboarding');
});

it('lets onboarded users open every tab with the active nav state', function (string $tab) {
    $this->actingAs(onboardedUser())
        ->get("/{$tab}")
        ->assertOk()
        ->assertSee('aria-current="page"', false);
})->with(array_values(array_diff($tabs, ['me'])));

it('reaches the profile from the avatar on every tab', function () {
    $this->actingAs(onboardedUser())->get('/training')->assertSee('href="'.route('me').'"', false);
    $this->get('/me')->assertOk();
});

it('lists every routine in the global start sheet', function () {
    $user = onboardedUser();
    $routine = Routine::factory()->for($user)->create(['name' => 'Kaki Berat']);
    $other = Routine::factory()->create(['name' => 'Punya Orang Lain']);

    $this->actingAs($user)->get('/exercises')->assertOk()->assertSee('Kaki Berat')->assertDontSee('Punya Orang Lain');
});

it('renders the auth pages', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/login', '/register', '/forgot-password', '/reset-password/token?email=a@b.c', '/offline']);

it('registers a user and continues to onboarding', function () {
    $this->post('/register', [
        'name' => 'Budi',
        'email' => 'budi@example.com',
        'password' => 'rahasia-kuat-123',
        'password_confirmation' => 'rahasia-kuat-123',
    ])->assertRedirect('/training');

    $this->assertAuthenticated();
    $this->get('/training')->assertRedirect('/onboarding');
    $this->get('/onboarding')->assertOk();
});

it('uses English by default and Indonesian when chosen', function () {
    $this->get('/login')->assertSee('Forgot password?');

    $this->actingAs(onboardedUser())->get('/training')->assertSee('This week');
    $this->actingAs(onboardedUser(['locale' => 'id']))->get('/training')->assertSee('Minggu ini')->assertDontSee('This week');
});

it('translates the Indonesian names the app generated before English became the default', function () {
    $migration = require database_path('migrations/2026_12_23_000100_switch_to_english.php');

    expect($migration::translate('Hari 2 · Tarik'))->toBe('Day 2 · Pull')
        ->and($migration::translate('Hari 1 · Seluruh Tubuh A'))->toBe('Day 1 · Full Body A')
        ->and($migration::translate('Latihan bebas'))->toBe('Free workout')
        ->and($migration::translate('Latihan Baru 3'))->toBe('New Workout 3')
        ->and($migration::translate('Hari Kaki Saya'))->toBe('Hari Kaki Saya')
        ->and($migration::translate('Hari 1 · Tarik Berat'))->toBe('Hari 1 · Tarik Berat');
});
