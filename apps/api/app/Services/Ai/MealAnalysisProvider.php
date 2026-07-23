<?php

namespace App\Services\Ai;

interface MealAnalysisProvider
{
    /** @return array<string, mixed> */
    public function analyze(AnalysisInput $input): array;

    /** @return array<string, mixed> */
    public function refine(AnalysisInput $input): array;
}
