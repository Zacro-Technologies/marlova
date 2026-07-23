<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'caloriesBurned' => (float) $this->calories_burned,
            'durationMinutes' => $this->duration_minutes,
            'notes' => $this->notes,
            'occurredAt' => $this->occurred_at_utc?->toISOString(),
            'localDate' => $this->local_date?->toDateString(),
            'affectsDailyTarget' => $this->affects_daily_target,
        ];
    }
}
