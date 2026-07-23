<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'userId' => $this->user_id,
            'dateOfBirth' => $this->date_of_birth?->toDateString(),
            'sexForEnergyCalculation' => $this->sex_for_energy_calculation,
            'heightCm' => (float) $this->height_cm,
            'weightKg' => (float) $this->weight_kg,
            'activityLevel' => $this->activity_level,
            'preferredUnits' => $this->preferred_units,
            'handLengthMm' => $this->hand_length_mm,
            'palmWidthMm' => $this->palm_width_mm,
            'handSetupSkipped' => $this->hand_setup_skipped,
            'timezone' => $this->timezone,
        ];
    }
}
