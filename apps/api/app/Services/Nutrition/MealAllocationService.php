<?php

namespace App\Services\Nutrition;

final class MealAllocationService
{
    /** @var array<string, float> */
    private const WEIGHTS = [
        'breakfast' => 0.25,
        'lunch' => 0.30,
        'dinner' => 0.35,
        'snack' => 0.10,
    ];

    /**
     * @param  array<string, int|float>  $consumed
     * @return array<string, array{consumed: int, recommendedFinal: int, suggestedRemaining: int}>
     */
    public function allocate(int $target, array $consumed): array
    {
        $consumed = array_map(
            fn (string $category): float => max(0, (float) ($consumed[$category] ?? 0)),
            array_keys(self::WEIGHTS),
        );
        $consumed = array_combine(array_keys(self::WEIGHTS), $consumed);
        $totalConsumed = array_sum($consumed);

        if ($target <= $totalConsumed) {
            return array_map(
                fn (float $value): array => ['consumed' => (int) round($value), 'recommendedFinal' => (int) round($value), 'suggestedRemaining' => 0],
                $consumed,
            );
        }

        $low = 0.0;
        $high = $target / min(self::WEIGHTS);
        for ($iteration = 0; $iteration < 80; $iteration++) {
            $lambda = ($low + $high) / 2;
            $allocated = 0.0;
            foreach (self::WEIGHTS as $category => $weight) {
                $allocated += max($consumed[$category], $lambda * $weight);
            }
            if ($allocated > $target) {
                $high = $lambda;
            } else {
                $low = $lambda;
            }
        }

        $raw = [];
        $floored = [];
        foreach (self::WEIGHTS as $category => $weight) {
            $raw[$category] = max($low * $weight - $consumed[$category], 0);
            $floored[$category] = (int) floor($raw[$category]);
        }
        $leftover = (int) round($target - $totalConsumed) - array_sum($floored);
        uksort($raw, fn (string $a, string $b): int => ($raw[$b] - floor($raw[$b])) <=> ($raw[$a] - floor($raw[$a])));
        foreach (array_keys($raw) as $category) {
            if ($leftover <= 0) {
                break;
            }
            $floored[$category]++;
            $leftover--;
        }

        $result = [];
        foreach (self::WEIGHTS as $category => $_weight) {
            $result[$category] = [
                'consumed' => (int) round($consumed[$category]),
                'recommendedFinal' => (int) round($consumed[$category] + $floored[$category]),
                'suggestedRemaining' => max(0, $floored[$category]),
            ];
        }

        return $result;
    }
}
