<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GoalRequest;
use App\Http\Resources\GoalResource;
use App\Models\NutritionGoal;
use App\Services\Nutrition\GoalRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GoalController extends Controller
{
    public function recommend(Request $request, GoalRecommendationService $service): GoalResource
    {
        $profile = $request->user()->profile()->firstOrFail();
        $preview = new NutritionGoal($service->recommend($profile));
        $preview->id = (string) Str::ulid();

        return new GoalResource($preview);
    }

    public function show(Request $request): GoalResource
    {
        return new GoalResource($request->user()->nutritionGoals()->latest('effective_from')->latest('created_at')->firstOrFail());
    }

    public function update(GoalRequest $request, GoalRecommendationService $service): JsonResponse
    {
        $data = $request->validated();
        $profile = $request->user()->profile()->firstOrFail();
        $recommendation = $service->recommend($profile);
        $goal = $request->user()->nutritionGoals()->create([
            'effective_from' => now($profile->timezone)->toDateString(),
            'base_calories' => $data['baseCalories'],
            'protein_g' => $data['proteinG'] ?? null,
            'carbohydrates_g' => $data['carbohydratesG'] ?? null,
            'fat_g' => $data['fatG'] ?? null,
            'source' => 'manual',
            'formula_version' => GoalRecommendationService::FORMULA_VERSION,
            'calculation_inputs_json' => $recommendation['calculation_inputs_json'],
        ]);
        if ($request->user()->onboarding_step === 'goals') {
            $request->user()->update(['onboarding_step' => 'hand']);
        }

        return (new GoalResource($goal))->response()->setStatusCode(200);
    }
}
