<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\PushNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Delayed until the rest ends. A newer schedule or a cancel replaces the token in the cache,
 * so only the latest rest of the user is announced.
 */
class SendRestOverPush implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $userId, public string $token, public array $payload) {}

    public static function key(int $userId): string
    {
        return "rest-push:{$userId}";
    }

    public function handle(PushNotifier $push): void
    {
        if (Cache::get(self::key($this->userId)) !== $this->token) {
            return;
        }
        Cache::forget(self::key($this->userId));
        if ($user = User::find($this->userId)) {
            $push->send($user, $this->payload);
        }
    }
}
