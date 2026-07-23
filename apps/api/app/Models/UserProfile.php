<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'user_id';

    protected $keyType = 'string';

    protected $fillable = ['date_of_birth', 'sex_for_energy_calculation', 'height_cm', 'weight_kg', 'activity_level', 'preferred_units', 'hand_length_mm', 'palm_width_mm', 'hand_setup_skipped', 'timezone'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'height_cm' => 'decimal:2', 'weight_kg' => 'decimal:2', 'hand_setup_skipped' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
