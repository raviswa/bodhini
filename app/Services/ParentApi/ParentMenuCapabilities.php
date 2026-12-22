<?php

namespace App\Services\ParentApi;

use App\Enums\ParentMenuCapability;
use App\Models\StudentRecord;

/**
 * Shared menu rows for Autom8 WhatsApp and the Parent PWA.
 */
class ParentMenuCapabilities
{
    public function __construct(private ParentPickupAccess $pickups) {}

    /**
     * @param  list<string>  $programmeTypes
     * @return list<string>
     */
    public function forEnrollment(StudentRecord $enrollment, array $programmeTypes = [], bool $channelCanAnnounce = true): array
    {
        $capabilities = ParentMenuCapability::defaultValues();

        if (!$this->pickups->campusHasPickupVerification($enrollment)) {
            $capabilities = $this->without($capabilities, ParentMenuCapability::ManagePickups);
        }

        if ($programmeTypes === [] && !$channelCanAnnounce) {
            $capabilities = $this->without($capabilities, ParentMenuCapability::Announcements);
        }

        return $capabilities;
    }

    /**
     * @param  list<string>  $capabilities
     * @return list<string>
     */
    private function without(array $capabilities, ParentMenuCapability $remove): array
    {
        return array_values(array_filter(
            $capabilities,
            static fn (string $capability): bool => $capability !== $remove->value,
        ));
    }
}
