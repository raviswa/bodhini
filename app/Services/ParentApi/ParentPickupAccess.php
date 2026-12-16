<?php

namespace App\Services\ParentApi;

use App\Enums\PickupVerificationMode;
use App\Models\AuthorisedPickup;
use App\Models\StudentRecord;
use App\Services\Attendance\AttendanceSettingsResolver;

/**
 * Decide whether a guardian may manage authorised pickup people for a learner.
 */
class ParentPickupAccess
{
    public function __construct(private AttendanceSettingsResolver $settings) {}

    /**
     * A campus that does not check pickup people at checkout has no pickup list to manage.
     */
    public function campusHasPickupVerification(StudentRecord $enrollment): bool
    {
        $school = $enrollment->school;

        if ($school === null) {
            return false;
        }

        return $this->settings->forScan($school)->pickup_verification !== PickupVerificationMode::Off;
    }

    public function pickupBelongsToEnrollment(AuthorisedPickup $pickup, StudentRecord $enrollment): bool
    {
        return (int) $pickup->student_record_id === (int) $enrollment->id
            && (int) $pickup->school_id === (int) $enrollment->school_id;
    }
}
