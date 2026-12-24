<?php

namespace App\Models;

use App\Enums\SetType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutSet extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id', 'workout_id'];

    protected function casts(): array
    {
        return [
            'set_type' => SetType::class,
            'weight_kg' => 'float',
            'distance_m' => 'integer',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /** weight × reps; assisted sets (negative weight) add nothing. */
    public function volume(): float
    {
        return max(0.0, (float) $this->weight_kg) * (int) $this->reps;
    }

    public function countsTowardVolume(): bool
    {
        return $this->is_completed && $this->set_type !== SetType::Warmup;
    }
}
