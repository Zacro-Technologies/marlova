<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'key', 'action', 'request_hash', 'response_status', 'response_body_json', 'expires_at'];

    protected function casts(): array
    {
        return ['response_body_json' => 'array', 'expires_at' => 'datetime'];
    }
}
