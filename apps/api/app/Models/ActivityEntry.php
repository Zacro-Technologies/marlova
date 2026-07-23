<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActivityEntry extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = ['user_id', 'occurred_at_utc', 'local_date', 'name', 'calories_burned', 'duration_minutes', 'notes', 'affects_daily_target'];

    protected function casts(): array
    {
        return ['occurred_at_utc' => 'datetime', 'local_date' => 'date', 'calories_burned' => 'decimal:2', 'affects_daily_target' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
