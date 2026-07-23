<?php

namespace Tests\Unit;

use App\Services\Ai\GeminiResultSanitizer;
use PHPUnit\Framework\TestCase;

class GeminiResultSanitizerTest extends TestCase
{
    public function test_it_discards_non_object_entries_from_optional_object_lists(): void
    {
        $result = (new GeminiResultSanitizer)->sanitize([
            'description' => 'Test meal',
            'productMatches' => [
                ['name' => 'Valid product'],
                'not a product object',
                null,
            ],
            'sources' => [
                false,
                ['publisher' => 'Valid source'],
            ],
        ]);

        $this->assertSame([['name' => 'Valid product']], $result['productMatches']);
        $this->assertSame([['publisher' => 'Valid source']], $result['sources']);
        $this->assertSame('Test meal', $result['description']);
    }
}
