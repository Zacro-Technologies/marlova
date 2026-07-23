<?php

namespace App\Services\Ai;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;

final class AnalysisSchemaValidator
{
    public function __construct(private readonly AiResourceLocator $resources) {}

    /** @param array<string, mixed> $result @return array<string, mixed> */
    public function validate(array $result): array
    {
        $schemaPath = $this->resources->path('contracts/meal-analysis.schema.json');
        $schema = json_decode((string) file_get_contents($schemaPath), flags: JSON_THROW_ON_ERROR);
        $data = json_decode((string) json_encode($result, JSON_THROW_ON_ERROR));
        $validation = (new Validator)->validate($data, $schema);

        if (! $validation->isValid()) {
            $formatter = new ErrorFormatter;
            $failures = $formatter->formatFlat(
                $validation->error(),
                fn ($error): array => [
                    'keyword' => $error->keyword(),
                    'path' => $formatter->formatErrorKey($error),
                ],
            );

            throw new \DomainException('The analysis provider returned a response that does not match schema v1: '.json_encode($failures, JSON_THROW_ON_ERROR));
        }

        $totals = $result['totals'];
        $range = $result['range'];
        foreach (['calories', 'proteinG', 'carbohydratesG', 'fatG'] as $field) {
            if (($totals[$field] ?? -1) < 0) {
                throw new \DomainException("Analysis nutrition cannot contain a negative {$field} value.");
            }
        }
        if ($range['caloriesMin'] > $totals['calories'] || $range['caloriesMax'] < $totals['calories']) {
            throw new \DomainException('The calorie range must contain the point estimate.');
        }

        $componentCalories = collect($result['components'])->sum(fn (array $component): float => (float) $component['nutrition']['calories']);
        $tolerance = max(50, (float) $totals['calories'] * 0.10);
        if (abs($componentCalories - (float) $totals['calories']) > $tolerance) {
            throw new \DomainException('Component calories do not reconcile with meal calories.');
        }

        return $result;
    }
}
