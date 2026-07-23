<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionGoal extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'effective_from', 'base_calories', 'protein_g', 'carbohydrates_g', 'fat_g', 'source', 'formula_version', 'calculation_inputs_json'];

    protected function casts(): array
    {
        return ['effective_from' => 'date', 'protein_g' => 'decimal:2', 'carbohydrates_g' => 'decimal:2', 'fat_g' => 'decimal:2', 'calculation_inputs_json' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
