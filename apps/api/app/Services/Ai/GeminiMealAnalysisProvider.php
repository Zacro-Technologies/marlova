<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class GeminiMealAnalysisProvider implements MealAnalysisProvider
{
    public function __construct(
        private readonly AnalysisSchemaValidator $validator,
        private readonly AiResourceLocator $resources,
        private readonly GeminiSchemaAdapter $schemaAdapter,
        private readonly GeminiResultSanitizer $resultSanitizer,
    ) {}

    public function analyze(AnalysisInput $input): array
    {
        return $this->request($input, config('services.gemini.analysis_model'), 'meal-analysis-v1.md');
    }

    public function refine(AnalysisInput $input): array
    {
        return $this->request($input, config('services.gemini.refinement_model'), 'meal-refinement-v1.md');
    }

    /** @return array<string, mixed> */
    private function request(AnalysisInput $input, string $model, string $promptFile): array
    {
        if (! config('services.gemini.key')) {
            throw new \RuntimeException('GEMINI_API_KEY is required for the Gemini analysis driver.');
        }

        $contract = json_decode((string) file_get_contents($this->resources->path('contracts/meal-analysis.schema.json')), true, flags: JSON_THROW_ON_ERROR);
        $schema = $this->schemaAdapter->transform($contract);
        $prompt = (string) file_get_contents($this->resources->path("prompts/{$promptFile}"));
        $context = json_encode($input->snapshot(), JSON_THROW_ON_ERROR);
        $body = [
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => "{$prompt}\n\nAnalysis context:\n{$context}"],
                    ['inlineData' => ['mimeType' => $input->imageMime, 'data' => base64_encode($input->imageBytes)]],
                ],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => $schema,
                'temperature' => 0.2,
            ],
        ];

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $response = $this->client()->post("/v1beta/models/{$model}:generateContent", $body)->throw();
            $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
            if (! is_string($text)) {
                throw new \DomainException('Gemini returned no structured analysis content.');
            }

            try {
                $decoded = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
                $result = $this->validator->validate($this->resultSanitizer->sanitize($decoded));
            } catch (\DomainException $exception) {
                if ($attempt === 2) {
                    throw $exception;
                }

                continue;
            }

            $inputTokens = (int) data_get($response->json(), 'usageMetadata.promptTokenCount', 0);
            $outputTokens = (int) data_get($response->json(), 'usageMetadata.candidatesTokenCount', 0);
            $result['_providerMeta'] = [
                'model' => $model,
                'inputTokens' => $inputTokens,
                'outputTokens' => $outputTokens,
                'estimatedCost' => (($inputTokens * (float) config('services.gemini.input_cost_per_million')) + ($outputTokens * (float) config('services.gemini.output_cost_per_million'))) / 1_000_000,
            ];

            return $result;
        }

        throw new \DomainException('Gemini could not produce a valid structured analysis response.');
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://generativelanguage.googleapis.com')
            ->withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.gemini.timeout_seconds', 45))
            ->retry(3, 350, throw: false);
    }
}
