<?php

namespace App\Services\School;

use App\Models\Organization;
use App\Models\School;
use App\Models\SchoolDomain;
use Illuminate\Http\Request;

/**
 * Resolve verified organization and campus domains.
 * The domain selects context; membership still controls access.
 */
class DomainContext
{
    private ?SchoolDomain $domain = null;

    private bool $resolved = false;

    private bool $platformHost = false;

    private ?string $tenantSlug = null;

    /**
     * Work out which address this request came in on.
     */
    public function resolveFor(Request $request): ?SchoolDomain
    {
        $host = SchoolDomain::tidy($request->getHost());
        $this->platformHost = $this->matchesPlatformHost($host);
        $this->tenantSlug = $this->slugFromTenantHost($host);

        $this->domain = SchoolDomain::forHost($host);

        if ($this->domain === null && $this->tenantSlug !== null) {
            $organization = Organization::query()->where('slug', $this->tenantSlug)->first();
            if ($organization !== null) {
                $this->domain = $organization->domains()
                    ->verified()
                    ->where('is_primary', true)
                    ->first();
            }
        }

        $this->resolved = true;

        return $this->domain;
    }

    /**
     * Get the address this request came in on, if it is a known one.
     */
    public function domain(): ?SchoolDomain
    {
        return $this->domain;
    }

    /**
     * Check whether this request came in on a known address.
     */
    public function has(): bool
    {
        return $this->domain !== null;
    }

    /**
     * Check whether the address was looked up for this request.
     */
    public function isResolved(): bool
    {
        return $this->resolved;
    }

    /**
     * Check whether this request hit the platform administration host.
     */
    public function isPlatformHost(): bool
    {
        return $this->platformHost;
    }

    /**
     * Get the organization slug implied by {slug}.{tenant_base_domain}.
     */
    public function tenantSlug(): ?string
    {
        return $this->tenantSlug;
    }

    /**
     * Get the organization this address belongs to.
     */
    public function organization(): ?Organization
    {
        if ($this->domain?->organization !== null) {
            return $this->domain->organization;
        }

        if ($this->tenantSlug === null) {
            return null;
        }

        return Organization::query()->where('slug', $this->tenantSlug)->first();
    }

    /**
     * Get the campus this address opens, when it names one.
     *
     * A campus that has since joined another organization is not opened by
     * an address its old organization proved.
     */
    public function school(): ?School
    {
        $school = $this->domain?->school;

        if ($school === null || $school->organization_id !== $this->domain->organization_id) {
            return null;
        }

        return $school;
    }

    /**
     * Set the address by hand, which the tests and the console need.
     */
    public function set(?SchoolDomain $domain): void
    {
        $this->domain = $domain;
        $this->resolved = true;
        $this->platformHost = false;
        $this->tenantSlug = null;
    }

    /**
     * Forget the address of this request.
     */
    public function forget(): void
    {
        $this->domain = null;
        $this->resolved = false;
        $this->platformHost = false;
        $this->tenantSlug = null;
    }

    private function matchesPlatformHost(string $host): bool
    {
        $platformHost = SchoolDomain::tidy((string) config('tenancy.platform_host'));

        return $platformHost !== '' && $host === $platformHost;
    }

    private function slugFromTenantHost(string $host): ?string
    {
        $base = SchoolDomain::tidy((string) config('tenancy.tenant_base_domain'));

        if ($base === '' || !str_ends_with($host, '.'.$base)) {
            return null;
        }

        $slug = substr($host, 0, -(strlen($base) + 1));

        if ($slug === '' || str_contains($slug, '.')) {
            return null;
        }

        $platformHost = SchoolDomain::tidy((string) config('tenancy.platform_host'));
        if ($platformHost !== '' && $host === $platformHost) {
            return null;
        }

        return $slug;
    }
}
