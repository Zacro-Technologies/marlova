<?php

namespace App\Services\Ai;

final class GeminiResultSanitizer
{
    /** @param array<string, mixed> $result @return array<string, mixed> */
    public function sanitize(array $result): array
    {
        foreach (['productMatches', 'sources'] as $field) {
            if (isset($result[$field]) && is_array($result[$field])) {
                $result[$field] = array_values(array_filter($result[$field], is_array(...)));
            }
        }

        return $result;
    }
}
