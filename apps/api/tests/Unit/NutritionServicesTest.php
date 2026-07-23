<?php

namespace Tests\Unit;

use App\Models\UserProfile;
use App\Services\Nutrition\GoalRecommendationService;
use App\Services\Nutrition\MealAllocationService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NutritionServicesTest extends TestCase
{
    public function test_goal_recommendation_uses_birthday_and_versioned_formula(): void
    {
        $profile = new UserProfile([
            'date_of_birth' => '1990-07-23',
            'sex_for_energy_calculation' => 'female',
            'height_cm' => 165,
            'weight_kg' => 62,
            'activity_level' => 'moderate',
            'preferred_units' => 'metric',
            'timezone' => 'Asia/Tokyo',
        ]);
        $result = (new GoalRecommendationService)->recommend($profile, CarbonImmutable::parse('2026-07-22', 'Asia/Tokyo'));

        $this->assertSame(35, $result['calculation_inputs_json']['ageYears']);
        $this->assertSame(0, $result['base_calories'] % 50);
        $this->assertSame('mifflin-st-jeor-v1', $result['formula_version']);
        $this->assertSame(74.0, $result['protein_g']);
    }

    public function test_empty_day_uses_default_meal_weights(): void
    {
        $result = (new MealAllocationService)->allocate(2000, []);

        $this->assertSame(500, $result['breakfast']['suggestedRemaining']);
        $this->assertSame(600, $result['lunch']['suggestedRemaining']);
        $this->assertSame(700, $result['dinner']['suggestedRemaining']);
        $this->assertSame(200, $result['snack']['suggestedRemaining']);
    }

    public function test_overconsumed_category_is_never_allocated_less_than_consumed(): void
    {
        $result = (new MealAllocationService)->allocate(2000, ['breakfast' => 700]);

        $this->assertSame(0, $result['breakfast']['suggestedRemaining']);
        $this->assertSame(1300, array_sum(array_column($result, 'suggestedRemaining')));
    }

    /** @return array<string, array{int, array<string, int>}> */
    public static function exceededTargets(): array
    {
        return [
            'breakfast' => [2000, ['breakfast' => 2200]],
            'lunch' => [2000, ['lunch' => 2200]],
            'dinner' => [2000, ['dinner' => 2200]],
            'snack' => [2000, ['snack' => 2200]],
        ];
    }

    #[DataProvider('exceededTargets')]
    public function test_exceeded_target_sets_all_suggestions_to_zero(int $target, array $consumed): void
    {
        $result = (new MealAllocationService)->allocate($target, $consumed);

        $this->assertSame([0, 0, 0, 0], array_values(array_column($result, 'suggestedRemaining')));
    }
}
