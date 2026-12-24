<?php

namespace App\Http\Controllers;

use App\Jobs\SendRestOverPush;
use App\Models\PushSubscription;
use App\Services\PushNotifier;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PushController extends Controller
{
    public function subscribe(Request $request): Response
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);
        // An endpoint is one browser profile; whoever is signed in there now owns it.
        PushSubscription::updateOrCreate(['endpoint' => $data['endpoint']], [
            'user_id' => $request->user()->id,
            'p256dh' => $data['keys']['p256dh'],
            'auth' => $data['keys']['auth'],
        ]);

        return response()->noContent();
    }

    public function unsubscribe(Request $request): Response
    {
        $request->validate(['endpoint' => ['required', 'string', 'max:500']]);
        PushSubscription::where('user_id', $request->user()->id)->where('endpoint', $request->input('endpoint'))->delete();

        return response()->noContent();
    }

    /** Announce the end of the current rest by push, for when the page is asleep (locked phone, iOS). */
    public function scheduleRest(Request $request, PushNotifier $push): Response
    {
        $data = $request->validate([
            'seconds' => ['required', 'integer', 'between:1,900'],
            'body' => ['nullable', 'string', 'max:200'],
            'uuid' => ['required', 'uuid'],
            'rest_end' => ['required', 'integer'],
        ]);
        if (! $push->enabled()) {
            return response()->noContent();
        }
        $userId = $request->user()->id;
        $token = Str::random(16);
        Cache::put(SendRestOverPush::key($userId), $token, now()->addSeconds($data['seconds'] + 300));
        SendRestOverPush::dispatch($userId, $token, [
            'title' => __('Rest is over'),
            'body' => $data['body'] ?? '',
            'tag' => 'workout',
            'kind' => 'rest',
            'rest_end' => $data['rest_end'], // sw.js skips the alert when the page already showed it
            'url' => '/session?id='.$data['uuid'],
        ])->delay(now()->addSeconds($data['seconds']));

        return response()->noContent();
    }

    public function cancelRest(Request $request): Response
    {
        Cache::forget(SendRestOverPush::key($request->user()->id));

        return response()->noContent();
    }
}
