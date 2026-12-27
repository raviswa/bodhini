<?php

namespace App\Services\ParentApi;

use App\Enums\ParentMenuCapability;
use App\Enums\PortalArea;
use App\Models\StudentRecord;
use App\Services\Portal\PortalAccess;

/**
 * Shared menu rows for Autom8 WhatsApp and the Parent PWA.
 */
class ParentMenuCapabilities
{
    public function __construct(
        private ParentPickupAccess $pickups,
        private PortalAccess $portal,
    ) {}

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

        if (!$this->portal->areaIsOpen(PortalArea::Requests, $enrollment->school_id)) {
            $capabilities = $this->without($capabilities, ParentMenuCapability::FamilyRequests);
        }

        if (!$this->portal->areaIsOpen(PortalArea::Invoices, $enrollment->school_id)) {
            $capabilities = $this->without($capabilities, ParentMenuCapability::FeesAndReceipts);
        }

        if (!$this->portal->areaIsOpen(PortalArea::Attendance, $enrollment->school_id)) {
            $capabilities = $this->without($capabilities, ParentMenuCapability::ReportAbsence);
            $capabilities = $this->without($capabilities, ParentMenuCapability::LeaveRequests);
        }

        if (!$this->portal->areaIsOpen(PortalArea::Notices, $enrollment->school_id)) {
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
