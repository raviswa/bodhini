<?php

namespace App\Services\Modules;

use App\Enums\ModuleStatus;
use App\Enums\Offering;
use App\Enums\PlatformPermission;
use App\Models\School;
use App\Services\Authorization\SystemPermissionScope;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Catalogue of application modules gated by offerings and conditions.
 *
 * Evaluates offerings, conditions, Support override, and dead permissions for
 * sidebar, middleware, and Roles UI consumers.
 */
class ModuleRegistry
{
    /**
     * @var array<string, ModuleDefinition>|null
     */
    private ?array $definitions = null;

    public function __construct(
        private EffectiveOfferings $effectiveOfferings,
        private ModuleSupportOverride $supportOverride,
        private SystemPermissionScope $systemPermissionScope,
    ) {}

    public function get(string $key): ModuleDefinition
    {
        $definition = $this->all()[$key] ?? null;

        if ($definition === null) {
            throw new InvalidArgumentException("Unknown module [{$key}].");
        }

        return $definition;
    }

    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    /**
     * @return array<string, ModuleDefinition>
     */
    public function all(): array
    {
        return $this->definitions ??= $this->loadDefinitions();
    }

    /**
     * Whether the module is available for the campus under its effective offerings.
     *
     * Support override can reveal modules for platform admins (including
     * deprecated_hidden). Pass null to read the session override automatically.
     */
    public function enabled(string $key, School $school, ?bool $supportOverride = null): bool
    {
        $supportOverride ??= $this->activeSupportOverride();
        $definition = $this->get($key);

        if ($definition->status === ModuleStatus::DeprecatedHidden) {
            return $supportOverride;
        }

        if ($supportOverride) {
            return true;
        }

        if ($definition->status === ModuleStatus::Optional && $definition->requiresAnyOf === [] && $definition->requiresAllOf === []) {
            // Explicit org enable settings arrive later (e.g. syllabi post-pilot).
            return false;
        }

        $offerings = $this->effectiveOfferings->forCampus($school);

        if (!$this->matchesOfferings($definition, $offerings)) {
            return false;
        }

        return $this->matchesConditions($definition, $school);
    }

    /**
     * @return Collection<int, ModuleDefinition>
     */
    public function enabledFor(School $school, ?bool $supportOverride = null): Collection
    {
        $supportOverride ??= $this->activeSupportOverride();

        return collect($this->all())
            ->filter(fn (ModuleDefinition $definition): bool => $this->enabled($definition->key, $school, $supportOverride))
            ->sortBy(fn (ModuleDefinition $definition): array => [$definition->order, $definition->key])
            ->values();
    }

    /**
     * Permissions belonging to registry modules that are off for this campus,
     * plus permanently dead (ALREADY_REMOVED) permissions.
     *
     * @return list<string>
     */
    public function blockedPermissionsFor(School $school, ?bool $supportOverride = null): array
    {
        $supportOverride ??= $this->activeSupportOverride();
        $blocked = [];

        foreach ($this->deadPermissions() as $permission) {
            $blocked[$permission] = $permission;
        }

        foreach ($this->all() as $definition) {
            if ($this->enabled($definition->key, $school, $supportOverride)) {
                continue;
            }

            foreach ($definition->permissions as $permission) {
                $blocked[$permission] = $permission;
            }
        }

        return array_values($blocked);
    }

    /**
     * Permissions for surfaces Phase A already removed from the app.
     *
     * @return list<string>
     */
    public function deadPermissions(): array
    {
        $permissions = config('modules.dead_permissions', []);

        if (!is_array($permissions)) {
            return [];
        }

        $dead = [];

        foreach ($permissions as $permission) {
            if (is_string($permission) && $permission !== '') {
                $dead[] = $permission;
            }
        }

        return $dead;
    }

    public function activeSupportOverride(): bool
    {
        $actor = auth()->user();

        return $this->supportOverride->isActive()
            && $actor !== null
            && $this->systemPermissionScope->allows($actor, PlatformPermission::ManagePlatform);
    }

    /**
     * Hook for plan-based gating. No plan data exists yet — always passes.
     */
    public function planFeatureAllows(string $feature, School $school): bool
    {
        return true;
    }

    /**
     * @param  list<Offering>  $offerings
     */
    private function matchesOfferings(ModuleDefinition $definition, array $offerings): bool
    {
        if ($definition->requiresAllOf !== []) {
            foreach ($definition->requiresAllOf as $required) {
                if (!in_array($required, $offerings, true)) {
                    return false;
                }
            }
        }

        if ($definition->requiresAnyOf === []) {
            return true;
        }

        foreach ($definition->requiresAnyOf as $required) {
            if (in_array($required, $offerings, true)) {
                return true;
            }
        }

        return false;
    }

    private function matchesConditions(ModuleDefinition $definition, School $school): bool
    {
        foreach ($definition->conditions as $condition) {
            if (str_starts_with($condition, 'plan_feature:')) {
                $feature = substr($condition, strlen('plan_feature:'));

                if (!$this->planFeatureAllows($feature, $school)) {
                    return false;
                }

                continue;
            }

            if ($condition === 'multi_campus') {
                $campusCount = School::query()
                    ->where('organization_id', $school->organization_id)
                    ->count();

                if ($campusCount < 2) {
                    return false;
                }

                continue;
            }

            if ($condition === 'channel_connected') {
                // Wired when WhatsApp consumers read the registry (Phase 6).
                continue;
            }

            if (str_starts_with($condition, 'feature:')) {
                // Existing Feature flags stay separate until Phase 2 middleware merges.
                continue;
            }
        }

        return true;
    }

    /**
     * @return array<string, ModuleDefinition>
     */
    private function loadDefinitions(): array
    {
        /** @var list<array<string, mixed>> $modules */
        $modules = config('modules.modules', []);
        $definitions = [];

        foreach ($modules as $module) {
            $definition = ModuleDefinition::fromConfig($module);
            $definitions[$definition->key] = $definition;
        }

        return $definitions;
    }
}
