<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MealResource extends JsonResource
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
            'category' => $this->category,
            'sourceType' => $this->source_type,
            'status' => $this->status,
            'loggedAt' => $this->logged_at_utc?->toISOString(),
            'localDate' => $this->local_date?->toDateString(),
            'timezone' => $this->timezone,
            'userDescription' => $this->user_description,
            'currentDescription' => $this->current_description,
            'hasImage' => $this->image_object_key !== null,
            'imageUrl' => $this->image_object_key !== null ? "/api/v1/meals/{$this->id}/image" : null,
            'product' => [
                'name' => $this->product_name,
                'brand' => $this->product_brand,
                'variant' => $this->product_variant,
                'packageSize' => $this->package_size,
            ],
            'analyses' => AnalysisResource::collection($this->whenLoaded('analyses')),
            'confirmedAnalysis' => new AnalysisResource($this->whenLoaded('confirmedAnalysis')),
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
