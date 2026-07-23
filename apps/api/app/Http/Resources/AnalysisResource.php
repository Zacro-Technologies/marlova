<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnalysisResource extends JsonResource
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
            'version' => $this->version_number,
            'type' => $this->type,
            'description' => $this->description,
            'totals' => [
                'calories' => $this->calories,
                'proteinG' => (float) $this->protein_g,
                'carbohydratesG' => (float) $this->carbohydrates_g,
                'fatG' => (float) $this->fat_g,
            ],
            'range' => ['caloriesMin' => $this->calories_min, 'caloriesMax' => $this->calories_max],
            'confidence' => $this->confidence,
            'confidenceReasons' => $this->confidence_reasons_json,
            'assumptions' => $this->assumptions_json,
            'clarificationQuestion' => $this->clarification_question_json,
            'components' => $this->whenLoaded('components', fn () => $this->components->map(fn ($component) => [
                'id' => $component->id,
                'name' => $component->name,
                'quantity' => ['value' => (float) $component->quantity_value, 'unit' => $component->quantity_unit, 'estimatedGrams' => (float) $component->estimated_grams],
                'preparation' => $component->preparation,
                'sourceType' => $component->source_type,
                'nutrition' => ['calories' => $component->calories, 'proteinG' => (float) $component->protein_g, 'carbohydratesG' => (float) $component->carbohydrates_g, 'fatG' => (float) $component->fat_g],
                'confidence' => $component->confidence,
            ])),
            'productMatches' => $this->whenLoaded('productMatches', fn () => $this->productMatches->map(function ($match): array {
                $source = $match->relationLoaded('sources') ? $match->sources->first() : null;

                return [
                    'id' => $match->id,
                    'name' => $match->name,
                    'brand' => $match->brand,
                    'variant' => $match->variant,
                    'packageSize' => $match->package_size,
                    'serving' => $match->serving_size,
                    'matchConfidence' => $match->match_confidence,
                    'publisher' => $source?->publisher,
                    'sourceUrl' => $source?->source_reference,
                    'confirmedByUser' => $match->confirmed_by_user,
                ];
            })),
            'model' => $this->model,
            'promptVersion' => $this->prompt_version,
            'schemaVersion' => $this->schema_version,
            'createdAt' => $this->created_at?->toISOString(),
        ];
    }
}
