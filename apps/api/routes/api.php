<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DayController;
use App\Http\Controllers\Api\V1\GoalController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MealAnalysisController;
use App\Http\Controllers\Api\V1\MealController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('health');
    Route::middleware('throttle:identity')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/password/forgot', [AuthController::class, 'forgotPassword']);
        Route::post('/password/reset', [AuthController::class, 'resetPassword']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/onboarding/complete', function (Request $request) {
            $request->user()->update(['onboarding_step' => 'completed']);

            return response()->json(status: 204);
        });

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::post('/goals/recommend', [GoalController::class, 'recommend']);
        Route::get('/goals/current', [GoalController::class, 'show']);
        Route::put('/goals/current', [GoalController::class, 'update']);

        Route::get('/meals', [MealController::class, 'index']);
        Route::post('/meals', [MealController::class, 'store'])->middleware(['throttle:uploads', 'idempotent']);
        Route::get('/meals/{meal}', [MealController::class, 'show']);
        Route::get('/meals/{meal}/image', [MealController::class, 'showImage']);
        Route::patch('/meals/{meal}', [MealController::class, 'update']);
        Route::delete('/meals/{meal}', [MealController::class, 'destroy'])->middleware('idempotent');
        Route::post('/meals/{meal}/image', [MealController::class, 'uploadImage'])->middleware(['verified', 'throttle:uploads', 'idempotent']);
        Route::delete('/meals/{meal}/image', [MealController::class, 'destroyImage'])->middleware('idempotent');
        Route::post('/meals/{meal}/analyze', [MealAnalysisController::class, 'analyze'])->middleware(['verified', 'throttle:analysis']);
        Route::post('/meals/{meal}/refine', [MealAnalysisController::class, 'refine'])->middleware(['verified', 'throttle:refinement']);
        Route::post('/meals/{meal}/confirm', [MealAnalysisController::class, 'confirm'])->middleware('idempotent');
        Route::get('/meals/{meal}/product-matches', [MealAnalysisController::class, 'productMatches']);
        Route::post('/meals/{meal}/product-match', [MealAnalysisController::class, 'confirmProductMatch'])->middleware('idempotent');

        Route::get('/days/{date}', [DayController::class, 'show']);
        Route::post('/activities', [ActivityController::class, 'store'])->middleware('idempotent');
        Route::patch('/activities/{activity}', [ActivityController::class, 'update']);
        Route::delete('/activities/{activity}', [ActivityController::class, 'destroy'])->middleware('idempotent');

        Route::post('/account/export', [AccountController::class, 'export'])->middleware('idempotent');
        Route::delete('/account', [AccountController::class, 'destroy'])->middleware('idempotent');
    });
});
