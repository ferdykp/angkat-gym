<?php

namespace App\Models;

use App\Enums\Equipment;
use App\Enums\TrackingType;
use App\Support\Images;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class Exercise extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'user_id'];

    protected static function booted(): void
    {
        // Built-in exercises (user_id null) are shared; custom ones only visible to their owner.
        static::addGlobalScope('visible', function (Builder $query) {
            if (Auth::hasUser()) {
                $query->where(fn ($q) => $q->whereNull($query->qualifyColumn('user_id'))
                    ->orWhere($query->qualifyColumn('user_id'), Auth::id()));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'equipment' => Equipment::class,
            'tracking_type' => TrackingType::class,
            'instructions' => 'array',
            'images' => 'array',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function muscles(): BelongsToMany
    {
        return $this->belongsToMany(Muscle::class)->withPivot('role');
    }

    public function primaryMuscles(): BelongsToMany
    {
        return $this->muscles()->wherePivot('role', 'primary');
    }

    public function isCustom(): bool
    {
        return $this->user_id !== null;
    }

    /** @return list<string> public URLs */
    public function imageUrls(): array
    {
        if ($this->photo_path) {
            return [Storage::disk('public')->url($this->photo_path)];
        }

        return array_map(fn ($path) => asset('exercise-images/'.$path), $this->images ?? []);
    }

    /** Small image for lists; falls back to the full image when no thumbnail exists. */
    public function thumbnailUrl(): ?string
    {
        if ($this->photo_path) {
            return Storage::disk('public')->url(Images::thumbPath($this->photo_path) ?? $this->photo_path);
        }
        $first = $this->images[0] ?? null;

        return $first ? asset('exercise-images/'.(Images::thumbPath($first) ?? $first)) : null;
    }

    /** Compact shape used by the JSON API, picker and workout session. */
    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'equipment' => $this->equipment?->value,
            'mechanic' => $this->mechanic,
            'tracking_type' => $this->tracking_type->value,
            'muscles' => $this->muscles->where('pivot.role', 'primary')->map->label()->values(),
            'slugs' => $this->muscles->where('pivot.role', 'primary')->pluck('slug')->values(),
            'image' => $this->thumbnailUrl(),
            'is_custom' => $this->isCustom(),
        ];
    }
}
