<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\SubscriptionStatus;
use App\Models\OperatingEntity;
use App\Models\Organization;
use App\Models\School;
use App\Models\SchoolOperatingProfile;
use App\Models\User;
use App\Services\Admin\AdminService;
use App\Services\School\SchoolService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Open a customer organization, its first campus, and the person who will run it.
 *
 * The platform administrator who does this is not made a member of the campus.
 */
class OnboardOrganization
{
    public function __construct(
        private CreateOrganization $createOrganization,
        private GrantOrganizationMembership $grantOrganizationMembership,
        private SchoolService $schoolService,
        private AdminService $adminService,
        private RecordAuditEvent $recordAuditEvent,
        private ProvisionTenantDomain $provisionTenantDomain,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     code?: string|null,
     *     address?: string|null,
     *     email?: string|null,
     *     phone?: string|null,
     *     trial_ends_at: Carbon|string,
     *     campus_name: string,
     *     campus_address: string,
     *     campus_country: string,
     *     campus_state: string,
     *     campus_city: string,
     *     campus_postal_code: string,
     *     campus_initials?: string|null,
     *     campus_email?: string|null,
     *     campus_phone?: string|null,
     *     campus_timezone?: string|null,
     *     admin_name: string,
     *     admin_email: string
     * }  $attributes
     * @return array{organization: Organization, operating_entity: OperatingEntity, school: School, admin: User}
     */
    public function onboard(array $attributes, User $actor): array
    {
        $previousSchoolId = school_context()->id();

        try {
            return DB::transaction(function () use ($attributes, $actor): array {
                $organizationAttributes = [
                    'name' => $attributes['name'],
                    'address' => $attributes['address'] ?? null,
                    'email' => $attributes['email'] ?? null,
                    'phone' => $attributes['phone'] ?? null,
                ];

                if (filled($attributes['code'] ?? null)) {
                    $organizationAttributes['code'] = $attributes['code'];
                }

                $organization = $this->createOrganization->create($organizationAttributes, $actor);
                $organization->forceFill([
                    'subscription_status' => SubscriptionStatus::Trial,
                    'trial_ends_at' => Carbon::parse($attributes['trial_ends_at'])->startOfDay(),
                ])->save();

                $operatingEntity = $organization->primaryOperatingEntity();
                if ($operatingEntity === null) {
                    throw new \RuntimeException('Onboarding requires a primary operating entity.');
                }

                $school = $this->schoolService->createSchool([
                    'organization_id' => $organization->id,
                    'operating_entity_id' => $operatingEntity->id,
                    'name' => $attributes['campus_name'],
                    'address' => $attributes['campus_address'],
                    'country' => $attributes['campus_country'],
                    'state' => $attributes['campus_state'],
                    'city' => $attributes['campus_city'],
                    'postal_code' => $attributes['campus_postal_code'],
                    'initials' => $attributes['campus_initials'] ?? null,
                    'email' => $attributes['campus_email'] ?? null,
                    'phone' => $attributes['campus_phone'] ?? null,
                    'timezone' => $attributes['campus_timezone'] ?? null,
                ]);
                $school->operatingProfile()->firstOrCreate([], [
                    'preset' => SchoolOperatingProfile::DEFAULT_PRESET,
                    'labels' => SchoolOperatingProfile::labelsFor(SchoolOperatingProfile::DEFAULT_PRESET),
                ]);

                school_context()->set($school, remember: false);

                $admin = $this->adminService->createAdmin([
                    'name' => $attributes['admin_name'],
                    'email' => $attributes['admin_email'],
                    'school_id' => $school->id,
                ]);

                $this->grantOrganizationMembership->grant($admin, $organization, $actor);

                $this->provisionTenantDomain->provision($organization, $school, $actor);

                $this->recordAuditEvent->record(
                    AuditAction::OrganizationOnboarded,
                    $organization,
                    [
                        'organization_id' => $organization->id,
                        'operating_entity_id' => $operatingEntity->id,
                        'school_id' => $school->id,
                        'admin_id' => $admin->id,
                        'slug' => $organization->slug,
                        'subscription_status' => SubscriptionStatus::Trial->value,
                        'trial_ends_at' => $organization->trial_ends_at?->toDateString(),
                    ],
                    $actor,
                    $school,
                );

                return [
                    'organization' => $organization->refresh(),
                    'operating_entity' => $operatingEntity->refresh(),
                    'school' => $school->refresh(),
                    'admin' => $admin->refresh(),
                ];
            }, attempts: 3);
        } finally {
            $previous = $previousSchoolId === null ? null : School::query()->find($previousSchoolId);
            school_context()->set($previous, remember: false);
        }
    }
}
