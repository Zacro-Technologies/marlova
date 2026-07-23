<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\DeleteUserData;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\GoalResource;
use App\Http\Resources\MealResource;
use App\Http\Resources\ProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function export(Request $request): JsonResponse
    {
        $user = $request->user()->load('profile', 'nutritionGoals', 'meals.analyses.components', 'activities');

        return response()->json([
            'exportedAt' => now()->toISOString(),
            'profile' => $user->profile ? new ProfileResource($user->profile) : null,
            'goals' => GoalResource::collection($user->nutritionGoals),
            'meals' => MealResource::collection($user->meals),
            'activities' => ActivityResource::collection($user->activities),
        ]);
    }

    public function destroy(Request $request, DeleteUserData $action): JsonResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $action->execute($request->user());
        $request->session()->invalidate();

        return response()->json(status: 202);
    }
}
