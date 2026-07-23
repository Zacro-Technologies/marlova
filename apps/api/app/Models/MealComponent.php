<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealComponent extends Model
{
    use HasUlids;

    protected $fillable = ['analysis_version_id', 'name', 'quantity_value', 'quantity_unit', 'estimated_grams', 'preparation', 'calories', 'protein_g', 'carbohydrates_g', 'fat_g', 'source_type', 'confidence'];

    public function analysisVersion(): BelongsTo
    {
        return $this->belongsTo(MealAnalysisVersion::class, 'analysis_version_id');
    }
}
