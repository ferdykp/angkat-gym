<?php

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
})->with($tabs);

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

it('uses Indonesian by default and English when chosen', function () {
    $this->get('/login')->assertSee('Lupa password?');

    $this->actingAs(onboardedUser(['locale' => 'en']))->get('/training')->assertSee('This week');
});
