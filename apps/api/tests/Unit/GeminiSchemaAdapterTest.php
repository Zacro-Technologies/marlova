<?php

namespace Tests\Unit;

use App\Services\Ai\AiResourceLocator;
use App\Services\Ai\GeminiSchemaAdapter;
use Tests\TestCase;

class GeminiSchemaAdapterTest extends TestCase
{
    public function test_it_inlines_contract_references_and_keeps_the_required_output_shape(): void
    {
        $path = (new AiResourceLocator)->path('contracts/meal-analysis.schema.json');
        $contract = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        $schema = (new GeminiSchemaAdapter)->transform($contract);
        $encoded = json_encode($schema, JSON_THROW_ON_ERROR);

        $this->assertSame('object', $schema['type']);
        $this->assertContains('components', $schema['required']);
        $this->assertSame('array', $schema['properties']['components']['type']);
        $this->assertSame('object', $schema['properties']['components']['items']['type']);
        $this->assertStringNotContainsString('$ref', $encoded);
        $this->assertStringNotContainsString('$defs', $encoded);
        $this->assertStringNotContainsString('$schema', $encoded);
        $this->assertStringContainsString('maxLength', $encoded);
        $this->assertStringNotContainsString('maxItems', $encoded);
    }
}
