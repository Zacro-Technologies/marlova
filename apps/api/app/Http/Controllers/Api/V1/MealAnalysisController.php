<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\AnalyzeMeal;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnalyzeMealRequest;
use App\Http\Requests\ConfirmMealRequest;
use App\Http\Requests\RefineMealRequest;
use App\Http\Resources\AnalysisResource;
use App\Http\Resources\MealResource;
use App\Models\Meal;
use App\Models\ProductMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MealAnalysisController extends Controller
{
    public function analyze(AnalyzeMealRequest $request, Meal $meal, AnalyzeMeal $action): JsonResponse
    {
        $this->authorize('update', $meal);
        abort_if(! $meal->image_object_key, 409, 'A processed image is required.');
        $analysis = $this->run($request, fn () => $action->execute($meal, $this->idempotencyKey($request)));

        return response()->json(['mealId' => $meal->id, 'analysis' => new AnalysisResource($analysis)], 201);
    }

    public function refine(RefineMealRequest $request, Meal $meal, AnalyzeMeal $action): JsonResponse
    {
        $this->authorize('update', $meal);
        abort_unless($meal->analyses()->whereKey($request->string('analysisVersionId'))->exists(), 404);
        $analysis = $this->run($request, fn () => $action->execute($meal, $this->idempotencyKey($request), 'refinement', $request->string('description')->toString()));

        return response()->json(['mealId' => $meal->id, 'analysis' => new AnalysisResource($analysis)], 201);
    }

    public function confirm(ConfirmMealRequest $request, Meal $meal): MealResource
    {
        $this->authorize('update', $meal);
        $analysis = $meal->analyses()->whereKey($request->string('analysisVersionId'))->firstOrFail();
        $meal->update(['status' => 'confirmed', 'confirmed_analysis_version_id' => $analysis->id, 'current_description' => $analysis->description]);

        return new MealResource($meal->load('confirmedAnalysis.components', 'analyses.components'));
    }

    public function productMatches(Meal $meal): JsonResponse
    {
        $this->authorize('view', $meal);
        $matches = $meal->analyses()->latest('version_number')->firstOrFail()->productMatches()->with('sources')->orderBy('rank')->get();

        return response()->json($matches);
    }

    public function confirmProductMatch(Request $request, Meal $meal): JsonResponse
    {
        $this->authorize('update', $meal);
        $data = $request->validate(['productMatchId' => ['required', 'string']]);
        $match = ProductMatch::query()->whereKey($data['productMatchId'])->whereHas('analysisVersion', fn ($query) => $query->where('meal_id', $meal->id))->firstOrFail();
        $match->analysisVersion->productMatches()->update(['confirmed_by_user' => false]);
        $match->update(['confirmed_by_user' => true]);

        return response()->json($match->load('sources'));
    }

    private function idempotencyKey(Request $request): string
    {
        $key = $request->header('Idempotency-Key');
        abort_unless(is_string($key) && Str::isUuid($key), 422, 'A valid Idempotency-Key header is required.');

        return $key;
    }

    private function run(Request $request, \Closure $operation)
    {
        try {
            return $operation();
        } catch (\Throwable $exception) {
            report($exception);
            abort(response()->json(['error' => ['code' => 'ANALYSIS_TEMPORARILY_UNAVAILABLE', 'message' => 'The analysis could not be completed.', 'retryable' => true, 'retryAfterSeconds' => 30, 'requestId' => $request->attributes->get('request_id', (string) Str::uuid()), 'fieldErrors' => (object) []]], 503));
        }
    }
}
