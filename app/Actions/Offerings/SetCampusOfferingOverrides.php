<?php

namespace App\Actions\Offerings;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\Offering;
use App\Models\CampusOfferingOverride;
use App\Models\School;
use App\Models\User;
use App\Services\Modules\EffectiveOfferings;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Replace a campus override map. Any override rows mean the campus no longer
 * inherits organization offerings until the overrides are cleared.
 */
class SetCampusOfferingOverrides
{
    public function __construct(
        private RecordAuditEvent $recordAuditEvent,
        private EffectiveOfferings $effectiveOfferings,
    ) {}

    /**
     * @param  list<Offering|string>  $offerings
     */
    public function set(School $school, array $offerings, ?User $actor = null): void
    {
        $enabled = $this->normalize($offerings);

        if ($enabled === []) {
            throw new InvalidArgumentException('A campus override must keep at least one offering enabled.');
        }

        DB::transaction(function () use ($school, $enabled, $actor): void {
            $before = $this->effectiveOfferings->forCampus($school);

            CampusOfferingOverride::query()
                ->where('school_id', $school->id)
                ->delete();

            foreach ($enabled as $offering) {
                CampusOfferingOverride::query()->create([
                    'school_id' => $school->id,
                    'offering' => $offering,
                    'enabled' => true,
                ]);
            }

            $this->effectiveOfferings->forgetForCampus($school);

            $after = $this->effectiveOfferings->forCampus($school);

            $this->recordAuditEvent->record(
                AuditAction::CampusOfferingsChanged,
                $school,
                [
                    'organization_id' => $school->organization_id,
                    'school_id' => $school->id,
                    'mode' => 'override',
                    'before' => array_map(static fn (Offering $offering): string => $offering->value, $before),
                    'after' => array_map(static fn (Offering $offering): string => $offering->value, $after),
                ],
                $actor,
                $school,
            );
        }, attempts: 3);
    }

    /**
     * Remove all override rows so the campus inherits the organization again.
     */
    public function clear(School $school, ?User $actor = null): void
    {
        if (!$this->effectiveOfferings->campusHasOverrides($school)) {
            return;
        }

        DB::transaction(function () use ($school, $actor): void {
            $before = $this->effectiveOfferings->forCampus($school);

            CampusOfferingOverride::query()
                ->where('school_id', $school->id)
                ->delete();

            $this->effectiveOfferings->forgetForCampus($school);

            $after = $this->effectiveOfferings->forCampus($school);

            $this->recordAuditEvent->record(
                AuditAction::CampusOfferingsChanged,
                $school,
                [
                    'organization_id' => $school->organization_id,
                    'school_id' => $school->id,
                    'mode' => 'inherit',
                    'before' => array_map(static fn (Offering $offering): string => $offering->value, $before),
                    'after' => array_map(static fn (Offering $offering): string => $offering->value, $after),
                ],
                $actor,
                $school,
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
