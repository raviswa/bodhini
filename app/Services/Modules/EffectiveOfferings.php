<?php

namespace App\Services\Modules;

use App\Enums\Offering;
use App\Models\CampusOfferingOverride;
use App\Models\Organization;
use App\Models\OrganizationOffering;
use App\Models\School;
use Illuminate\Support\Facades\Cache;

/**
 * Resolve which offerings are in force for an organization or campus.
 *
 * Campus overrides, when any row exists for that school, replace the
 * organization set entirely. Campuses with no override rows inherit the
 * organization set so org changes keep propagating.
 */
class EffectiveOfferings
{
    private const CACHE_SECONDS = 3600;

    /**
     * @return list<Offering>
     */
    public function forOrganization(Organization|int $organization): array
    {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;

        /** @var list<string> $values */
        $values = Cache::remember(
            $this->organizationCacheKey($organizationId),
            self::CACHE_SECONDS,
            fn (): array => $this->loadOrganizationValues($organizationId),
        );

        return $this->hydrate($values);
    }

    /**
     * @return list<Offering>
     */
    public function forCampus(School $school): array
    {
        $organizationId = (int) $school->organization_id;

        /** @var list<string> $values */
        $values = Cache::remember(
            $this->campusCacheKey($organizationId, $school->id),
            self::CACHE_SECONDS,
            function () use ($school, $organizationId): array {
                if ($this->campusHasOverrides($school)) {
                    return $this->loadCampusOverrideValues($school->id);
                }

                return $this->loadOrganizationValues($organizationId);
            },
        );

        return $this->hydrate($values);
    }

    public function campusHasOverrides(School|int $school): bool
    {
        $schoolId = $school instanceof School ? $school->id : $school;

        return CampusOfferingOverride::query()->where('school_id', $schoolId)->exists();
    }

    /**
     * @return list<string>
     */
    public function valuesForCampus(School $school): array
    {
        return array_map(static fn (Offering $offering): string => $offering->value, $this->forCampus($school));
    }

    public function includes(School $school, Offering $offering): bool
    {
        return in_array($offering, $this->forCampus($school), true);
    }

    public function forgetForOrganization(Organization|int $organization): void
    {
        $organizationId = $organization instanceof Organization ? $organization->id : $organization;

        Cache::forget($this->organizationCacheKey($organizationId));

        $schoolIds = School::query()
            ->where('organization_id', $organizationId)
            ->pluck('id');

        foreach ($schoolIds as $schoolId) {
            Cache::forget($this->campusCacheKey($organizationId, (int) $schoolId));
        }
    }

    public function forgetForCampus(School $school): void
    {
        Cache::forget($this->campusCacheKey((int) $school->organization_id, $school->id));
    }

    public function organizationCacheKey(int $organizationId): string
    {
        return "offerings:organization:{$organizationId}";
    }

    public function campusCacheKey(int $organizationId, int $schoolId): string
    {
        return "offerings:effective:{$organizationId}:{$schoolId}";
    }

    /**
     * @return list<string>
     */
    private function loadOrganizationValues(int $organizationId): array
    {
        $values = OrganizationOffering::query()
            ->where('organization_id', $organizationId)
            ->where('enabled', true)
            ->orderBy('offering')
            ->pluck('offering')
            ->map(static fn (Offering|string $offering): string => $offering instanceof Offering ? $offering->value : $offering)
            ->values()
            ->all();

        // Until onboarding writes offerings (Phase 4), an empty profile stays open
        // so existing campuses are not locked out of tuition/preschool modules.
        if ($values === []) {
            return Offering::values();
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    private function loadCampusOverrideValues(int $schoolId): array
    {
        return CampusOfferingOverride::query()
            ->where('school_id', $schoolId)
            ->where('enabled', true)
            ->orderBy('offering')
            ->pluck('offering')
            ->map(static fn (Offering|string $offering): string => $offering instanceof Offering ? $offering->value : $offering)
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $values
     * @return list<Offering>
     */
    private function hydrate(array $values): array
    {
        $offerings = [];

        foreach ($values as $value) {
            $offerings[] = Offering::from($value);
        }

        return $offerings;
    }
}
