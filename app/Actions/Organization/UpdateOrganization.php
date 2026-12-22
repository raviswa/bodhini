<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Models\Organization;
use App\Models\User;
use App\Support\AppBranding;
use Illuminate\Support\Facades\DB;

class UpdateOrganization
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    /**
     * @param  array{name: string, code?: string|null, address?: string|null, email?: string|null, phone?: string|null}  $attributes
     */
    public function update(Organization $organization, array $attributes, ?User $actor = null): Organization
    {
        return DB::transaction(function () use ($organization, $attributes, $actor): Organization {
            $organization->fill($attributes);
            $changed = array_keys($organization->getDirty());

            if (in_array('app_branding', $changed, true) && $this->brandingMatchesOriginal($organization)) {
                $changed = array_values(array_diff($changed, ['app_branding']));
            }

            if ($changed === []) {
                if ($organization->isDirty()) {
                    $organization->save();
                }

                return $organization;
            }

            $organization->save();

            $this->recordAuditEvent->record(
                AuditAction::OrganizationUpdated,
                $organization,
                ['organization_id' => $organization->id, 'changed' => $changed],
                $actor,
            );

            return $organization;
        }, attempts: 3);
    }

    /**
     * MySQL JSON can rewrite key order and spacing, so compare the branding values.
     */
    private function brandingMatchesOriginal(Organization $organization): bool
    {
        $original = $organization->getRawOriginal('app_branding');
        $decoded = is_string($original) ? json_decode($original, true) : $original;
        $before = AppBranding::fromArray(
            is_array($decoded) ? $decoded : null,
            (string) $organization->getRawOriginal('name'),
        );

        return $before->toArray() === $organization->branding()->toArray();
    }
}
