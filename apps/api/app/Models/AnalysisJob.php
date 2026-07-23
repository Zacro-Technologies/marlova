<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisJob extends Model
{
    use HasUlids;

    protected $fillable = ['meal_id', 'idempotency_key', 'status', 'attempt_count', 'started_at', 'completed_at', 'retry_after', 'failure_code', 'failure_message', 'provider_metadata_json'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime', 'retry_after' => 'datetime', 'provider_metadata_json' => 'array'];
    }

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }
}
