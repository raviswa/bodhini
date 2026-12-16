<?php

namespace App\Actions\Offerings;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\Offering;
use App\Models\Organization;
use App\Models\OrganizationOffering;
use App\Models\User;
use App\Services\Modules\EffectiveOfferings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Replace the organization's enabled offerings and audit the change.
 *
 * Turning an offering off never deletes programme or learner data.
 */
class SetOrganizationOfferings
{
    public function __construct(
        private RecordAuditEvent $recordAuditEvent,
        private EffectiveOfferings $effectiveOfferings,
    ) {}

    /**
     * @param  list<Offering|string>  $offerings
     */
    public function set(Organization $organization, array $offerings, ?User $actor = null): void
    {
        $enabled = $this->normalize($offerings);

        if ($enabled === []) {
            throw new InvalidArgumentException('An organization must keep at least one offering enabled.');
        }

        DB::transaction(function () use ($organization, $enabled, $actor): void {
            $before = $this->effectiveOfferings->forOrganization($organization);

            OrganizationOffering::query()
                ->where('organization_id', $organization->id)
                ->delete();

            foreach ($enabled as $offering) {
                OrganizationOffering::query()->create([
                    'organization_id' => $organization->id,
                    'offering' => $offering,
                    'enabled' => true,
                ]);
            }

            $this->effectiveOfferings->forgetForOrganization($organization);

            $after = $this->effectiveOfferings->forOrganization($organization);

            $this->recordAuditEvent->record(
                AuditAction::OrganizationOfferingsChanged,
                $organization,
                [
                    'organization_id' => $organization->id,
                    'before' => array_map(static fn (Offering $offering): string => $offering->value, $before),
                    'after' => array_map(static fn (Offering $offering): string => $offering->value, $after),
                ],
                $actor,
            );
        }, attempts: 3);
    }

    /**
     * @param  list<Offering|string>  $offerings
     * @return list<Offering>
     */
    private function normalize(array $offerings): array
    {
        $normalized = [];

        foreach ($offerings as $offering) {
            $value = $offering instanceof Offering ? $offering : Offering::from($offering);
            $normalized[$value->value] = $value;
        }

        ksort($normalized);

        return array_values($normalized);
    }
}
