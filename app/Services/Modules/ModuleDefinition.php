<?php

namespace App\Services\Modules;

use App\Enums\ModuleStatus;
use App\Enums\Offering;
use InvalidArgumentException;

/**
 * One entry from the module registry.
 */
final class ModuleDefinition
{
    /**
     * @param  array<string, string>  $labelOverrides
     * @param  list<string>  $routes
     * @param  list<string>  $permissions
     * @param  list<Offering>  $requiresAnyOf
     * @param  list<Offering>  $requiresAllOf
     * @param  list<string>  $conditions
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly array $labelOverrides,
        public readonly ?string $sidebarGroup,
        public readonly int $order,
        public readonly array $routes,
        public readonly array $permissions,
        public readonly array $requiresAnyOf,
        public readonly array $requiresAllOf,
        public readonly array $conditions,
        public readonly ModuleStatus $status,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(array $config): self
    {
        $key = $config['key'] ?? null;

        if (!is_string($key) || $key === '') {
            throw new InvalidArgumentException('Each module registry entry needs a key.');
        }

        $label = $config['label'] ?? $key;
        $labelOverrides = $config['label_overrides'] ?? [];
        $routes = $config['routes'] ?? [];
        $permissions = $config['permissions'] ?? [];
        $requiresAnyOf = $config['requires_any_of'] ?? [];
        $requiresAllOf = $config['requires_all_of'] ?? [];
        $conditions = $config['conditions'] ?? [];
        $status = $config['status'] ?? null;

        if (!is_string($label) || $label === '') {
            throw new InvalidArgumentException("Module [{$key}] needs a label.");
        }

        if (!is_string($status) || $status === '') {
            throw new InvalidArgumentException("Module [{$key}] needs a status.");
        }

        return new self(
            key: $key,
            label: $label,
            labelOverrides: is_array($labelOverrides) ? self::stringMap($labelOverrides) : [],
            sidebarGroup: isset($config['sidebar_group']) && is_string($config['sidebar_group'])
                ? $config['sidebar_group']
                : null,
            order: (int) ($config['order'] ?? 0),
            routes: is_array($routes) ? self::stringList($routes) : [],
            permissions: is_array($permissions) ? self::stringList($permissions) : [],
            requiresAnyOf: is_array($requiresAnyOf) ? self::offerings($requiresAnyOf) : [],
            requiresAllOf: is_array($requiresAllOf) ? self::offerings($requiresAllOf) : [],
            conditions: is_array($conditions) ? self::stringList($conditions) : [],
            status: ModuleStatus::from($status),
        );
    }

    public function labelFor(?Offering $offering = null): string
    {
        if ($offering !== null && isset($this->labelOverrides[$offering->value])) {
            return $this->labelOverrides[$offering->value];
        }

        return $this->label;
    }

    /**
     * @param  array<mixed>  $values
     * @return list<Offering>
     */
    private static function offerings(array $values): array
    {
        $offerings = [];

        foreach ($values as $value) {
            if (!is_string($value)) {
                throw new InvalidArgumentException('Offering requirements must be strings.');
            }

            $offerings[] = Offering::from($value);
        }

        return $offerings;
    }

    /**
     * @param  array<mixed>  $values
     * @return list<string>
     */
    private static function stringList(array $values): array
    {
        $list = [];

        foreach ($values as $value) {
            if (!is_string($value)) {
                throw new InvalidArgumentException('Expected a list of strings.');
            }

            $list[] = $value;
        }

        return $list;
    }

    /**
     * @param  array<mixed>  $values
     * @return array<string, string>
     */
    private static function stringMap(array $values): array
    {
        $map = [];

        foreach ($values as $key => $value) {
            if (!is_string($key) || !is_string($value)) {
                throw new InvalidArgumentException('Label overrides must be string keys and values.');
            }

            $map[$key] = $value;
        }

        return $map;
    }
}
