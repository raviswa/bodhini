<?php

namespace App\Services\Autom8;

use InvalidArgumentException;

class Autom8EventSlugRegistry
{
    /**
     * @return array{category_intent: 'utility'|'marketing', variables: list<string>}
     */
    public function definition(string $slug): array
    {
        /** @var array<string, array{category_intent: string, variables: list<string>}> $map */
        $map = config('autom8-event-slugs', []);

        if (!isset($map[$slug])) {
            throw new InvalidArgumentException('Unknown Autom8 system slug: '.$slug);
        }

        $definition = $map[$slug];
        $intent = $definition['category_intent'];

        if (!in_array($intent, ['utility', 'marketing'], true)) {
            throw new InvalidArgumentException('Invalid category_intent for slug: '.$slug);
        }

        return [
            'category_intent' => $intent,
            'variables' => $definition['variables'],
        ];
    }

    /**
     * @param  array<string, string>  $variables
     */
    public function assertVariables(string $slug, array $variables): void
    {
        $required = $this->definition($slug)['variables'];

        foreach ($required as $key) {
            if (!array_key_exists($key, $variables) || $variables[$key] === '') {
                throw new InvalidArgumentException("Missing Autom8 variable [{$key}] for slug [{$slug}].");
            }
        }
    }
}
