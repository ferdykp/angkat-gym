<?php

namespace App\Models;

use App\Support\Units;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutineItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id', 'routine_id'];

    protected function casts(): array
    {
        return ['target_weight_kg' => 'float'];
    }

    public function routine(): BelongsTo
    {
        return $this->belongsTo(Routine::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /** "3 × 12", "3 × 0:30" or "1 × 5 km · 30:00" */
    public function summary(): string
    {
        $target = $this->target_seconds || $this->target_distance_m
            ? implode(' · ', array_filter([
                $this->target_distance_m ? Units::distance($this->target_distance_m) : null,
                $this->target_seconds ? Units::duration($this->target_seconds) : null,
            ]))
            : ($this->target_reps ?? '—');

        return $this->target_sets.' × '.$target;
    }
}
