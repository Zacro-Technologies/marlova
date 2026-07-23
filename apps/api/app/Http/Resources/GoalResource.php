<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoalResource extends JsonResource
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
            'effectiveFrom' => $this->effective_from?->toDateString(),
            'baseCalories' => $this->base_calories,
            'proteinG' => $this->protein_g === null ? null : (float) $this->protein_g,
            'carbohydratesG' => $this->carbohydrates_g === null ? null : (float) $this->carbohydrates_g,
            'fatG' => $this->fat_g === null ? null : (float) $this->fat_g,
            'source' => $this->source,
            'formulaVersion' => $this->formula_version,
            'calculationInputs' => $this->calculation_inputs_json,
        ];
    }
}
