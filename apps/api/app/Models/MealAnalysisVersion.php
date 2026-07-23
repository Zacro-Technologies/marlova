<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MealAnalysisVersion extends Model
{
    use HasUlids;

    protected $fillable = ['meal_id', 'version_number', 'type', 'model', 'prompt_version', 'schema_version', 'input_snapshot_json', 'description', 'calories', 'protein_g', 'carbohydrates_g', 'fat_g', 'calories_min', 'calories_max', 'confidence', 'confidence_reasons_json', 'assumptions_json', 'clarification_question_json', 'validated_response_json', 'input_tokens', 'output_tokens', 'estimated_cost', 'latency_ms'];

    protected function casts(): array
    {
        return ['input_snapshot_json' => 'array', 'confidence_reasons_json' => 'array', 'assumptions_json' => 'array', 'clarification_question_json' => 'array', 'validated_response_json' => 'array', 'protein_g' => 'decimal:2', 'carbohydrates_g' => 'decimal:2', 'fat_g' => 'decimal:2', 'estimated_cost' => 'decimal:6'];
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(MealComponent::class, 'analysis_version_id');
    }

    public function productMatches(): HasMany
    {
        return $this->hasMany(ProductMatch::class, 'analysis_version_id');
    }
}
