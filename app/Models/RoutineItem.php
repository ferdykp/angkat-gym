<?php

namespace App\Models;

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

    /** "3 × 12" or "3 × 30 dtk" */
    public function summary(): string
    {
        return $this->target_sets.' × '.($this->target_seconds ? $this->target_seconds.' '.__('dtk') : ($this->target_reps ?? '—'));
    }
}
