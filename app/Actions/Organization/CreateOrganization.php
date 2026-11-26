<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\User;
use App\Support\AppBranding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateOrganization
{
    public function __construct(
        private RecordAuditEvent $recordAuditEvent,
        private CreateOperatingEntity $createOperatingEntity,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     code?: string|null,
     *     slug?: string|null,
     *     address?: string|null,
     *     email?: string|null,
     *     phone?: string|null,
     *     app_branding?: array<string, mixed>|null,
     *     plan_code?: string|null,
     *     max_campuses?: int|null,
     *     max_children?: int|null,
     *     timezone?: string|null,
     *     gstin?: string|null,
     *     with_operating_entity?: bool
     * }  $attributes
     */
    public function create(array $attributes, ?User $actor = null): Organization
    {
        return DB::transaction(function () use ($attributes, $actor): Organization {
            $withOperatingEntity = $attributes['with_operating_entity'] ?? true;
            unset($attributes['with_operating_entity']);

            $code = $attributes['code'] ?? Str::upper(Str::random(12));
            $name = $attributes['name'];

            $organization = Organization::create([
                ...$attributes,
                'code' => $code,
                'slug' => $attributes['slug'] ?? Organization::uniqueSlugFrom($name, $code),
                'app_branding' => $attributes['app_branding'] ?? AppBranding::defaults($name),
                'timezone' => $attributes['timezone'] ?? 'Asia/Kolkata',
            ]);

            $this->recordAuditEvent->record(
                AuditAction::OrganizationCreated,
                $organization,
                [
                    'organization_id' => $organization->id,
                    'slug' => $organization->slug,
                ],
                $actor,
            );

            if ($withOperatingEntity) {
                $this->createOperatingEntity->create($organization, [
                    'name' => $organization->name,
                    'timezone' => $organization->timezone,
                ], $actor);
            }

            return $organization;
        }, attempts: 3);
    }
}
