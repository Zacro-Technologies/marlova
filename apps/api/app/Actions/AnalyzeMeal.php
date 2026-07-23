<?php

namespace App\Actions;

use App\Models\AnalysisJob;
use App\Models\Meal;
use App\Models\MealAnalysisVersion;
use App\Services\Ai\AnalysisInput;
use App\Services\Ai\MealAnalysisProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class AnalyzeMeal
{
    public function __construct(private readonly MealAnalysisProvider $provider) {}

    public function execute(Meal $meal, string $idempotencyKey, string $type = 'initial', ?string $editedDescription = null): MealAnalysisVersion
    {
        $job = AnalysisJob::query()->firstOrCreate(
            ['meal_id' => $meal->id, 'idempotency_key' => $idempotencyKey],
            ['status' => 'pending'],
        );
        if ($job->status === 'completed') {
            return $meal->analyses()->where('version_number', $job->provider_metadata_json['analysisVersion'] ?? null)->firstOrFail();
        }

        $job->update(['status' => 'processing', 'attempt_count' => $job->attempt_count + 1, 'started_at' => now()]);
        $meal->update(['status' => 'analyzing']);

        try {
            $imageBytes = Storage::disk(config('filesystems.default'))->get($meal->image_object_key);
            $previous = $meal->analyses()->latest('version_number')->first();
            $input = new AnalysisInput($meal->loadMissing('user.profile'), $imageBytes, $meal->image_mime, $job->id, $editedDescription, $previous?->validated_response_json);
            $startedAt = hrtime(true);
            $result = $type === 'refinement' ? $this->provider->refine($input) : $this->provider->analyze($input);
            $latency = (int) ((hrtime(true) - $startedAt) / 1_000_000);

            return DB::transaction(function () use ($meal, $job, $input, $result, $latency, $type): MealAnalysisVersion {
                $lockedMeal = Meal::query()->lockForUpdate()->findOrFail($meal->id);
                $versionNumber = ((int) $lockedMeal->analyses()->max('version_number')) + 1;
                $analysis = $lockedMeal->analyses()->create([
                    'version_number' => $versionNumber,
                    'type' => $type,
                    'model' => data_get($result, '_providerMeta.model', config('services.gemini.driver') === 'gemini' ? config('services.gemini.analysis_model') : 'demo-provider-v1'),
                    'prompt_version' => config('services.gemini.prompt_version'),
                    'schema_version' => (int) config('services.gemini.schema_version'),
                    'input_snapshot_json' => $input->snapshot(),
                    'description' => $result['description'],
                    'calories' => $result['totals']['calories'],
                    'protein_g' => $result['totals']['proteinG'],
                    'carbohydrates_g' => $result['totals']['carbohydratesG'],
                    'fat_g' => $result['totals']['fatG'],
                    'calories_min' => $result['range']['caloriesMin'],
                    'calories_max' => $result['range']['caloriesMax'],
                    'confidence' => $result['confidence'],
                    'confidence_reasons_json' => $result['confidenceReasons'],
                    'assumptions_json' => $result['assumptions'],
                    'clarification_question_json' => $result['clarificationQuestion'],
                    'validated_response_json' => $result,
                    'input_tokens' => data_get($result, '_providerMeta.inputTokens'),
                    'output_tokens' => data_get($result, '_providerMeta.outputTokens'),
                    'estimated_cost' => data_get($result, '_providerMeta.estimatedCost'),
                    'latency_ms' => $latency,
                ]);
                foreach ($result['components'] as $component) {
                    $analysis->components()->create([
                        'name' => $component['name'],
                        'quantity_value' => $component['quantity']['value'],
                        'quantity_unit' => $component['quantity']['unit'],
                        'estimated_grams' => $component['quantity']['estimatedGrams'],
                        'preparation' => $component['preparation'],
                        'calories' => $component['nutrition']['calories'],
                        'protein_g' => $component['nutrition']['proteinG'],
                        'carbohydrates_g' => $component['nutrition']['carbohydratesG'],
                        'fat_g' => $component['nutrition']['fatG'],
                        'source_type' => $component['sourceType'],
                        'confidence' => $component['confidence'],
                    ]);
                }
                foreach (array_values($result['productMatches'] ?? []) as $rank => $candidate) {
                    if (! is_array($candidate) || ! is_string($candidate['name'] ?? null)) {
                        continue;
                    }
                    $match = $analysis->productMatches()->create([
                        'name' => $candidate['name'],
                        'brand' => $candidate['brand'] ?? null,
                        'variant' => $candidate['variant'] ?? null,
                        'package_size' => $candidate['packageSize'] ?? null,
                        'serving_size' => $candidate['servingSize'] ?? null,
                        'match_confidence' => $candidate['matchConfidence'] ?? 'not_confirmed',
                        'rank' => $rank + 1,
                        'retrieved_at' => data_get($candidate, 'source.retrievedAt'),
                    ]);
                    $source = $candidate['source'] ?? null;
                    if (is_array($source) && is_string($source['publisher'] ?? null)) {
                        $retrievedAt = $source['retrievedAt'] ?? now()->toISOString();
                        $match->sources()->create([
                            'source_type' => $source['type'] ?? 'third_party',
                            'title' => $candidate['name'],
                            'publisher' => $source['publisher'],
                            'source_reference' => $source['url'] ?? null,
                            'nutrition_json' => $candidate['nutrition'] ?? null,
                            'retrieved_at' => $retrievedAt,
                            'retention_expires_at' => now()->addDays(30),
                        ]);
                    }
                }
                $lockedMeal->update(['status' => 'needs_review', 'current_description' => $result['description']]);
                $job->update(['status' => 'completed', 'completed_at' => now(), 'provider_metadata_json' => ['analysisVersion' => $versionNumber]]);

                return $analysis->load('components', 'productMatches.sources');
            });
        } catch (\Throwable $exception) {
            $job->update(['status' => $job->attempt_count < 3 ? 'retry_wait' : 'failed', 'failure_code' => 'ANALYSIS_PROVIDER_FAILURE', 'failure_message' => 'The analysis could not be completed.']);
            $meal->update(['status' => 'failed']);
            throw $exception;
        }
    }
}
