<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends a JSON payload (title, body, tag, url, kind) to every browser of a user; sw.js shows it.
 * Off until VAPID keys are configured (php artisan webpush:keys).
 */
class PushNotifier
{
    public function enabled(): bool
    {
        return filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'));
    }

    /** @return int pushes accepted by the push services */
    public function send(User $user, array $payload): int
    {
        $subscriptions = PushSubscription::where('user_id', $user->id)->get();
        if (! $this->enabled() || $subscriptions->isEmpty()) {
            return 0;
        }

        $push = new WebPush(['VAPID' => [
            'subject' => config('services.webpush.subject'),
            'publicKey' => config('services.webpush.public_key'),
            'privateKey' => config('services.webpush.private_key'),
        ]]);
        foreach ($subscriptions as $s) {
            $push->queueNotification(
                Subscription::create(['endpoint' => $s->endpoint, 'keys' => ['p256dh' => $s->p256dh, 'auth' => $s->auth]]),
                json_encode($payload),
                ['TTL' => 300, 'urgency' => 'high'],
            );
        }

        $sent = 0;
        foreach ($push->flush() as $report) {
            if ($report->isSuccess()) {
                $sent++;
            } elseif ($report->isSubscriptionExpired()) {
                // The browser unsubscribed or the user cleared site data.
                PushSubscription::where('endpoint', $report->getEndpoint())->delete();
            }
        }

        return $sent;
    }
}
