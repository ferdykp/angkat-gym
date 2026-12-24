<?php

use App\Jobs\SendRestOverPush;
use App\Models\PushSubscription;
use App\Services\PushNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = onboardedUser();
    config(['services.webpush.public_key' => 'pub', 'services.webpush.private_key' => 'priv']);
});

afterEach(fn () => Carbon::setTestNow());

$sub = fn (string $endpoint = 'https://push.example.com/abc') => ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'p', 'auth' => 'a']];

it('stores one subscription per browser and only deletes your own', function () use ($sub) {
    $this->actingAs($this->user)->postJson('/push/subscriptions', $sub())->assertNoContent();
    $this->postJson('/push/subscriptions', $sub())->assertNoContent();
    expect(PushSubscription::count())->toBe(1);

    $this->postJson('/push/subscriptions', ['endpoint' => 'http://insecure.example.com', 'keys' => ['p256dh' => 'p', 'auth' => 'a']])->assertUnprocessable();

    $other = onboardedUser();
    $this->actingAs($other)->deleteJson('/push/subscriptions', ['endpoint' => 'https://push.example.com/abc'])->assertNoContent();
    expect(PushSubscription::count())->toBe(1);

    // Same browser, new account: the endpoint moves to whoever is signed in.
    $this->postJson('/push/subscriptions', $sub())->assertNoContent();
    expect(PushSubscription::first()->user_id)->toBe($other->id);
});

it('schedules the rest push and only the latest one fires', function () {
    Queue::fake();
    $uuid = (string) Str::uuid();
    $body = ['seconds' => 90, 'body' => 'Bench · Set 2', 'uuid' => $uuid, 'rest_end' => 123];

    $this->actingAs($this->user)->postJson('/push/rest', $body)->assertNoContent();
    $this->postJson('/push/rest', $body)->assertNoContent();
    $jobs = Queue::pushed(SendRestOverPush::class);
    expect($jobs)->toHaveCount(2)
        ->and($jobs[1]->payload)->toMatchArray(['tag' => 'workout', 'kind' => 'rest', 'rest_end' => 123, 'url' => "/session?id={$uuid}"]);

    $push = Mockery::mock(PushNotifier::class);
    $push->shouldReceive('send')->once()->andReturn(1);
    $jobs[0]->handle($push); // replaced by the second schedule: no-op
    $jobs[1]->handle($push);
    $jobs[1]->handle($push); // token is used up
});

it('cancels the rest push and ignores it when push is not configured', function () {
    Queue::fake();
    $body = ['seconds' => 30, 'uuid' => (string) Str::uuid(), 'rest_end' => 1];
    $this->actingAs($this->user)->postJson('/push/rest', $body)->assertNoContent();
    $this->deleteJson('/push/rest')->assertNoContent();
    expect(Cache::get(SendRestOverPush::key($this->user->id)))->toBeNull();

    config(['services.webpush.private_key' => null]);
    $this->postJson('/push/rest', $body)->assertNoContent();
    Queue::assertPushed(SendRestOverPush::class, 1);
    $this->postJson('/push/rest', ['seconds' => 5000] + $body)->assertUnprocessable();
});

it('sends the training reminder once, on training days, unless you trained', function () {
    $this->user->profile->update(['timezone' => 'Asia/Jakarta', 'reminder_time' => '07:00', 'training_days' => [3], 'locale' => 'en']); // Wednesday
    $sent = 0;
    $push = Mockery::mock(PushNotifier::class);
    $push->shouldReceive('enabled')->andReturn(true);
    $push->shouldReceive('send')->andReturnUsing(function ($user, $payload) use (&$sent) {
        expect($payload['title'])->toBe('Time to train');
        $sent++;

        return 1;
    });
    app()->instance(PushNotifier::class, $push);

    Carbon::setTestNow(Carbon::parse('2026-12-22 23:55:00', 'UTC')); // 06:55 WIB: too early
    $this->artisan('push:reminders')->assertSuccessful();
    Carbon::setTestNow(Carbon::parse('2026-12-23 00:30:00', 'UTC')); // 07:30 WIB
    $this->artisan('push:reminders')->assertSuccessful();
    $this->artisan('push:reminders')->assertSuccessful(); // already reminded today
    expect($sent)->toBe(1);

    Carbon::setTestNow(Carbon::parse('2026-12-24 00:30:00', 'UTC')); // Thursday: not a training day
    $this->artisan('push:reminders')->assertSuccessful();
    expect($sent)->toBe(1);

    // Next Wednesday, but a workout is already finished that morning.
    $this->user->workouts()->create(['client_uuid' => (string) Str::uuid(), 'name' => 'W', 'status' => 'finished', 'started_at' => Carbon::parse('2026-12-29 23:00:00', 'UTC')->setTimezone(config('app.timezone')), 'finished_at' => Carbon::parse('2026-12-29 23:50:00', 'UTC')->setTimezone(config('app.timezone')), 'duration_seconds' => 3000]);
    Carbon::setTestNow(Carbon::parse('2026-12-30 00:30:00', 'UTC'));
    $this->artisan('push:reminders')->assertSuccessful();
    expect($sent)->toBe(1);
});

it('saves the voice countdown and reminder time settings', function () {
    $this->actingAs($this->user)->putJson('/me/settings', ['voice_enabled' => true, 'reminder_time' => '18:30'])->assertNoContent();
    expect($this->user->profile->fresh())->voice_enabled->toBeTrue()->reminder_time->toStartWith('18:30');

    $this->putJson('/me/settings', ['reminder_time' => null])->assertNoContent();
    expect($this->user->profile->fresh()->reminder_time)->toBeNull();
    $this->putJson('/me/settings', ['reminder_time' => '25:00'])->assertUnprocessable();
    $this->get('/me')->assertOk()->assertSee(__('Training reminder'))->assertSee(__('Push on this device'));
});
