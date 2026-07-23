<?php

namespace App\Services\Nutrition;

use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class GoalRecommendationService
{
    public const FORMULA_VERSION = 'mifflin-st-jeor-v1';

    /** @return array<string, mixed> */
    public function recommend(UserProfile $profile, ?CarbonInterface $calculationDate = null): array
    {
        $date = CarbonImmutable::instance($calculationDate ?? now($profile->timezone))->startOfDay();
        $birthday = CarbonImmutable::parse($profile->date_of_birth, $profile->timezone)->startOfDay();
        $ageYears = $date->year - $birthday->year;
        if ($date->format('md') < $birthday->format('md')) {
            $ageYears--;
        }
        $sexAdjustment = $profile->sex_for_energy_calculation === 'male' ? 5 : -161;
        $bmr = 10 * (float) $profile->weight_kg
            + 6.25 * (float) $profile->height_cm
            - 5 * $ageYears
            + $sexAdjustment;
        $multiplier = match ($profile->activity_level) {
            'low' => 1.20,
            'moderate' => 1.45,
            'high' => 1.70,
            default => throw new \DomainException('Unsupported activity level.'),
        };
        $calories = max(1000, (int) (round(($bmr * $multiplier) / 50) * 50));
        $protein = round(1.2 * (float) $profile->weight_kg);
        $fat = round(($calories * 0.25) / 9);
        $carbohydrates = max(0, round(($calories - $protein * 4 - $fat * 9) / 4));

        return [
            'effective_from' => $date->toDateString(),
            'base_calories' => $calories,
            'protein_g' => $protein,
            'carbohydrates_g' => $carbohydrates,
            'fat_g' => $fat,
            'source' => 'recommended',
            'formula_version' => self::FORMULA_VERSION,
            'calculation_inputs_json' => [
                'calculationDate' => $date->toDateString(),
                'ageYears' => $ageYears,
                'heightCm' => (float) $profile->height_cm,
                'weightKg' => (float) $profile->weight_kg,
                'activityLevel' => $profile->activity_level,
                'activityMultiplier' => $multiplier,
                'sexEquation' => $profile->sex_for_energy_calculation,
            ],
        ];
    }
}
