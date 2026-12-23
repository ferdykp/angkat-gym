<?php

namespace App\Models;

use App\Enums\RoutineSource;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Routine extends Model
{
    use BelongsToUser, HasFactory;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'source' => RoutineSource::class,
            'last_performed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(RoutineItem::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /** @return array<string, float> muscle slug => 1 (primary) or 0.5 (secondary) */
    public function muscleMap(): array
    {
        $map = [];
        foreach ($this->items as $item) {
            foreach ($item->exercise->muscles as $muscle) {
                $weight = $muscle->pivot->role === 'primary' ? 1 : 0.5;
                $map[$muscle->slug] = max($map[$muscle->slug] ?? 0, $weight);
            }
        }

        return $map;
    }

    /** Offline fallback for starting a session when POST /workouts is unreachable. */
    public function sessionTemplate(): array
    {
        return [
            'routine_id' => $this->id,
            'name' => $this->name,
            'exercises' => $this->items->map(fn ($item) => [
                'exercise' => $item->exercise->toCard(),
                'exercise_id' => $item->exercise_id,
                'rest_seconds' => $item->rest_seconds,
                'superset_group' => $item->superset_group,
                'sets' => array_fill(0, $item->target_sets, [
                    'set_type' => 'normal',
                    'weight_kg' => $item->target_weight_kg,
                    'reps' => $item->target_reps,
                    'duration_seconds' => $item->target_seconds,
                    'is_completed' => false,
                ]),
            ])->values()->all(),
        ];
    }

    /** Rough duration: ~40 s per set plus rest. */
    public function estimatedMinutes(): int
    {
        return (int) max(5, round($this->items->sum(fn ($i) => $i->target_sets * (40 + $i->rest_seconds)) / 60 / 5) * 5);
    }
}
