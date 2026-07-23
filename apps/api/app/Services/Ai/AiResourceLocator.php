<?php

namespace App\Services\Ai;

final class AiResourceLocator
{
    public function path(string $relativePath): string
    {
        $candidates = [
            base_path($relativePath),
            dirname(base_path(), 2).DIRECTORY_SEPARATOR.$relativePath,
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        throw new \RuntimeException("Required AI resource [{$relativePath}] is missing.");
    }
}
