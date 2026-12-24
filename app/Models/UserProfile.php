<?php

namespace App\Models;

use App\Enums\EquipmentLevel;
use App\Enums\Experience;
use App\Enums\Goal;
use App\Models\Concerns\BelongsToUser;
use App\Support\Formula;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    use BelongsToUser, HasFactory;

    protected $guarded = ['id', 'user_id'];

    protected function casts(): array
    {
        return [
            'goal' => Goal::class,
            'experience' => Experience::class,
            'equipment_level' => EquipmentLevel::class,
            'focus_areas' => 'array',
            'training_days' => 'array',
            'limitations' => 'array',
            'motivations' => 'array',
            'height_cm' => 'float',
            'weight_kg' => 'float',
            'target_weight_kg' => 'float',
            'bench_1rm' => 'float',
            'squat_1rm' => 'float',
            'deadlift_1rm' => 'float',
            'sound_enabled' => 'boolean',
            'vibration_enabled' => 'boolean',
            'voice_enabled' => 'boolean',
            'reminded_on' => 'date',
            'has_seen_workout_guide' => 'boolean',
        ];
    }

    public function bmi(): ?float
    {
        return $this->height_cm && $this->weight_kg ? Formula::bmi($this->weight_kg, $this->height_cm) : null;
    }
}
