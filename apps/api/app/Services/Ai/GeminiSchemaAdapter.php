<?php

namespace App\Services\Ai;

final class GeminiSchemaAdapter
{
    /** @param array<string, mixed> $schema @return array<string, mixed> */
    public function transform(array $schema): array
    {
        return $this->transformNode($schema, $schema);
    }

    /** @param array<string, mixed> $node @param array<string, mixed> $root @return array<string, mixed> */
    private function transformNode(array $node, array $root): array
    {
        if (isset($node['$ref']) && is_string($node['$ref'])) {
            $prefix = '#/$defs/';
            if (! str_starts_with($node['$ref'], $prefix)) {
                throw new \DomainException("Unsupported AI schema reference [{$node['$ref']}].");
            }

            $definition = $root['$defs'][substr($node['$ref'], strlen($prefix))] ?? null;
            if (! is_array($definition)) {
                throw new \DomainException("Undefined AI schema reference [{$node['$ref']}].");
            }

            return $this->transformNode($definition, $root);
        }

        $result = [];
        foreach ([
            'type',
            'required',
            'enum',
            'additionalProperties',
            'minLength',
            'maxLength',
            'minimum',
            'maximum',
        ] as $key) {
            if (array_key_exists($key, $node)) {
                $result[$key] = $node[$key];
            }
        }

        if (isset($node['properties']) && is_array($node['properties'])) {
            $result['properties'] = [];
            foreach ($node['properties'] as $name => $property) {
                if (is_array($property)) {
                    $result['properties'][$name] = $this->transformNode($property, $root);
                }
            }
        }

        if (isset($node['items']) && is_array($node['items'])) {
            $result['items'] = $this->transformNode($node['items'], $root);
        }

        foreach (['oneOf', 'anyOf'] as $key) {
            if (! isset($node[$key]) || ! is_array($node[$key])) {
                continue;
            }
            $result[$key] = array_values(array_map(
                fn (array $option): array => $this->transformNode($option, $root),
                array_filter($node[$key], 'is_array'),
            ));
        }

        return $result;
    }
}
