<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One browser that accepted Web Push for a user (endpoint + encryption keys from PushManager.subscribe()). */
class PushSubscription extends Model
{
    protected $fillable = ['user_id', 'endpoint', 'p256dh', 'auth'];
}
