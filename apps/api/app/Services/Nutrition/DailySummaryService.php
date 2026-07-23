<?php

namespace App\Services\Nutrition;

use App\Http\Resources\ActivityResource;
use App\Http\Resources\MealResource;
use App\Models\ActivityEntry;
use App\Models\Meal;
use App\Models\NutritionGoal;
use App\Models\User;
use Illuminate\Support\Collection;

final class DailySummaryService
{
    public function __construct(private readonly MealAllocationService $allocation) {}

    /** @return array<string, mixed> */
    public function forUserAndDate(User $user, string $date): array
    {
        $goal = NutritionGoal::query()->whereBelongsTo($user)->whereDate('effective_from', '<=', $date)->latest('effective_from')->latest('created_at')->first();
        $meals = Meal::query()->whereBelongsTo($user)->whereDate('local_date', $date)->where('status', 'confirmed')->with(['confirmedAnalysis.components', 'confirmedAnalysis.productMatches.sources'])->orderBy('logged_at_utc')->get();
        $activities = ActivityEntry::query()->whereBelongsTo($user)->whereDate('local_date', $date)->orderBy('occurred_at_utc')->get();
        $baseTarget = (int) ($goal?->base_calories ?? 0);
        $activityCalories = (int) round($activities->where('affects_daily_target', true)->sum('calories_burned'));
        $adjustedTarget = $baseTarget + $activityCalories;
        $consumed = (int) $meals->sum(fn (Meal $meal): int => (int) ($meal->confirmedAnalysis?->calories ?? 0));
        $categoryConsumed = collect(['breakfast', 'lunch', 'dinner', 'snack'])->mapWithKeys(fn (string $category): array => [
            $category => (int) $meals->where('category', $category)->sum(fn (Meal $meal): int => (int) ($meal->confirmedAnalysis?->calories ?? 0)),
        ])->all();

        return [
            'date' => $date,
            'timezone' => $user->profile?->timezone ?? 'UTC',
            'baseTarget' => $baseTarget,
            'activityCalories' => $activityCalories,
            'adjustedTarget' => $adjustedTarget,
            'consumed' => $consumed,
            'remaining' => max($adjustedTarget - $consumed, 0),
            'overTarget' => max($consumed - $adjustedTarget, 0),
            'macros' => [
                'protein' => $this->macro($goal?->protein_g, $meals, 'protein_g'),
                'carbohydrates' => $this->macro($goal?->carbohydrates_g, $meals, 'carbohydrates_g'),
                'fat' => $this->macro($goal?->fat_g, $meals, 'fat_g'),
            ],
            'mealSuggestions' => $this->allocation->allocate($adjustedTarget, $categoryConsumed),
            'meals' => MealResource::collection($meals)->resolve(),
            'activities' => ActivityResource::collection($activities)->resolve(),
        ];
    }

    /** @param Collection<int, Meal> $meals */
    private function macro(mixed $target, Collection $meals, string $column): array
    {
        $consumed = (float) $meals->sum(fn (Meal $meal): float => (float) ($meal->confirmedAnalysis?->{$column} ?? 0));
        $targetValue = $target === null ? null : (float) $target;

        return [
            'target' => $targetValue,
            'consumed' => round($consumed, 1),
            'remaining' => $targetValue === null ? null : max(round($targetValue - $consumed, 1), 0),
        ];
    }
}
