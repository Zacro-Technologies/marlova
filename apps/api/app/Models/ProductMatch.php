<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductMatch extends Model
{
    use HasUlids;

    protected $fillable = ['analysis_version_id', 'name', 'brand', 'variant', 'package_size', 'serving_size', 'match_confidence', 'rank', 'confirmed_by_user', 'retrieved_at'];

    protected function casts(): array
    {
        return ['confirmed_by_user' => 'boolean', 'retrieved_at' => 'datetime'];
    }

    public function analysisVersion(): BelongsTo
    {
        return $this->belongsTo(MealAnalysisVersion::class, 'analysis_version_id');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(ProductSource::class);
    }
}
