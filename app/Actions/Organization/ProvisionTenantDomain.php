<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\School;
use App\Models\SchoolDomain;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Attach the default {slug}.{tenant_base_domain} host for a new organization.
 *
 * Platform-managed subdomains are treated as verified at issue time.
 */
class ProvisionTenantDomain
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function provision(Organization $organization, ?School $school = null, ?User $actor = null): ?SchoolDomain
    {
        $base = trim((string) config('tenancy.tenant_base_domain'));

        if ($base === '' || !filled($organization->slug)) {
            return null;
        }

        $host = SchoolDomain::tidy($organization->slug.'.'.$base);

        $existing = SchoolDomain::query()->where('host', $host)->first();

        if ($existing !== null) {
            return $existing;
        }

        $organization->domains()->where('is_primary', true)->update(['is_primary' => false]);

        $domain = SchoolDomain::create([
            'organization_id' => $organization->id,
            'school_id' => $school?->id,
            'host' => $host,
            'is_primary' => true,
            'verification_token' => Str::lower(Str::random(32)),
            'verified_at' => now(),
            'created_by' => $actor?->id ?? auth()->id(),
        ]);

        $this->recordAuditEvent->record(
            AuditAction::SchoolDomainAdded,
            $domain,
            [
                'host' => $host,
                'organization_id' => $organization->id,
                'school_id' => $school?->id,
                'provisioned' => true,
            ],
            $actor,
            $school,
        );

        return $domain;
    }
}
