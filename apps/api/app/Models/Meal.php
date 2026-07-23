<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Meal extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = ['user_id', 'logged_at_utc', 'local_date', 'timezone', 'category', 'source_type', 'status', 'image_object_key', 'image_sha256', 'image_byte_size', 'image_width', 'image_height', 'image_mime', 'user_description', 'current_description', 'product_name', 'product_brand', 'product_variant', 'package_size', 'confirmed_analysis_version_id'];

    protected function casts(): array
    {
        return ['logged_at_utc' => 'datetime', 'local_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(MealAnalysisVersion::class);
    }

    public function analysisJobs(): HasMany
    {
        return $this->hasMany(AnalysisJob::class);
    }

    public function confirmedAnalysis(): BelongsTo
    {
        return $this->belongsTo(MealAnalysisVersion::class, 'confirmed_analysis_version_id');
    }
}
