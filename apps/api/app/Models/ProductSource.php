<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSource extends Model
{
    use HasUlids;

    protected $fillable = ['product_match_id', 'source_type', 'title', 'publisher', 'source_reference', 'nutrition_json', 'retrieved_at', 'retention_expires_at'];

    protected function casts(): array
    {
        return ['nutrition_json' => 'array', 'retrieved_at' => 'datetime', 'retention_expires_at' => 'datetime'];
    }

    public function productMatch(): BelongsTo
    {
        return $this->belongsTo(ProductMatch::class);
    }
}
