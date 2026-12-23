<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Muscle extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function exercises(): BelongsToMany
    {
        return $this->belongsToMany(Exercise::class)->withPivot('role');
    }

    public function label(): string
    {
        return app()->getLocale() === 'id' ? $this->name_id : $this->name;
    }
}
