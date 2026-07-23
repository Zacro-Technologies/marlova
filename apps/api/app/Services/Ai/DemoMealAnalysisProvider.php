<?php

namespace App\Services\Ai;

final class DemoMealAnalysisProvider implements MealAnalysisProvider
{
    public function __construct(private readonly AnalysisSchemaValidator $validator) {}

    public function analyze(AnalysisInput $input): array
    {
        return $this->result($input);
    }

    public function refine(AnalysisInput $input): array
    {
        return $this->result($input);
    }

    /** @return array<string, mixed> */
    private function result(AnalysisInput $input): array
    {
        $description = trim($input->editedDescription ?: (string) $input->meal->user_description) ?: 'Prepared mixed meal';
        $result = [
            'description' => $description,
            'observations' => [['statement' => 'Meal image supplied for local integration testing.', 'confidence' => 'moderate']],
            'components' => [[
                'name' => $description,
                'quantity' => ['value' => 1, 'unit' => 'serving', 'estimatedGrams' => 420],
                'preparation' => 'prepared',
                'sourceType' => 'estimated',
                'nutrition' => ['calories' => 560, 'proteinG' => 33, 'carbohydratesG' => 63, 'fatG' => 20],
                'confidence' => 'moderate',
            ]],
            'totals' => ['calories' => 560, 'proteinG' => 33, 'carbohydratesG' => 63, 'fatG' => 20, 'fiberG' => null, 'sugarG' => null, 'sodiumMg' => null],
            'range' => ['caloriesMin' => 470, 'caloriesMax' => 660],
            'confidence' => 'moderate',
            'confidenceReasons' => ['Full image supplied', 'User description applied', 'Hidden oil remains uncertain'],
            'assumptions' => ['Typical serving depth and a modest amount of cooking oil'],
            'clarificationQuestion' => null,
            'productMatches' => $input->meal->source_type === 'commercial' ? [[
                'name' => $input->meal->product_name ?: 'Demo packaged product',
                'brand' => $input->meal->product_brand,
                'variant' => $input->meal->product_variant,
                'packageSize' => $input->meal->package_size,
                'servingSize' => $input->meal->package_size ?: '1 serving',
                'matchConfidence' => $input->meal->product_name && $input->meal->product_brand ? 'likely_match' : 'possible_match',
                'nutrition' => ['calories' => 560, 'proteinG' => 33, 'carbohydratesG' => 63, 'fatG' => 20],
                'source' => ['type' => 'estimated', 'publisher' => 'Marlova demo provider', 'url' => null, 'retrievedAt' => now()->toISOString()],
            ]] : [],
            'sources' => [],
        ];

        return $this->validator->validate($result);
    }
}
