<?php

namespace App\Models;

use App\Enums\WorkoutStatus;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workout extends Model
{
    use BelongsToUser, HasFactory;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'status' => WorkoutStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'total_volume_kg' => 'float',
            'meta' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'client_uuid';
    }

    public function routine(): BelongsTo
    {
        return $this->belongsTo(Routine::class);
    }

    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutSet::class)->orderBy('exercise_position')->orderBy('position');
    }

    public function personalRecords(): HasMany
    {
        return $this->hasMany(PersonalRecord::class);
    }

    public function isFinished(): bool
    {
        return $this->status === WorkoutStatus::Finished;
    }
}
