<?php

namespace App\Services\Ai;

use App\Models\Meal;

final readonly class AnalysisInput
{
    /** @param array<string, mixed>|null $previousResult */
    public function __construct(
        public Meal $meal,
        public string $imageBytes,
        public string $imageMime,
        public string $requestId,
        public ?string $editedDescription = null,
        public ?array $previousResult = null,
    ) {}

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        $profile = $this->meal->user->profile;

        return [
            'mealId' => $this->meal->id,
            'requestId' => $this->requestId,
            'category' => $this->meal->category,
            'sourceType' => $this->meal->source_type,
            'localDate' => $this->meal->local_date->toDateString(),
            'timezone' => $this->meal->timezone,
            'description' => $this->editedDescription ?? $this->meal->user_description,
            'product' => [
                'name' => $this->meal->product_name,
                'brand' => $this->meal->product_brand,
                'variant' => $this->meal->product_variant,
                'packageSize' => $this->meal->package_size,
            ],
            'handMeasurements' => [
                'handLengthMm' => $profile?->hand_length_mm,
                'palmWidthMm' => $profile?->palm_width_mm,
            ],
            'preferredUnits' => $profile?->preferred_units,
            'image' => [
                'objectKey' => $this->meal->image_object_key,
                'sha256' => $this->meal->image_sha256,
                'mime' => $this->imageMime,
            ],
            'promptVersion' => config('services.gemini.prompt_version'),
            'schemaVersion' => (int) config('services.gemini.schema_version'),
            'previousAnalysisId' => $this->meal->confirmed_analysis_version_id,
        ];
    }
}
