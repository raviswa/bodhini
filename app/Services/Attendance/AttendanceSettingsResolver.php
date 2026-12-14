<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceDayMode;
use App\Enums\PickupVerificationMode;
use App\Models\AttendanceSetting;
use App\Models\School;

/**
 * Resolve effective attendance settings for a scan context.
 */
class AttendanceSettingsResolver
{
    public function forScan(School $school, ?int $programId = null): AttendanceSetting
    {
        $organizationId = $school->organization_id;

        if ($programId !== null) {
            $programme = AttendanceSetting::query()
                ->where('school_id', $school->id)
                ->where('program_id', $programId)
                ->first();

            if ($programme !== null) {
                return $programme;
            }
        }

        $campus = AttendanceSetting::query()
            ->where('school_id', $school->id)
            ->whereNull('program_id')
            ->first();

        if ($campus !== null) {
            return $campus;
        }

        return new AttendanceSetting([
            'organization_id' => $organizationId,
            'school_id' => $school->id,
            'program_id' => null,
            'mode' => AttendanceDayMode::InOut,
            'allow_multiple_pairs' => true,
            'debounce_seconds' => 30,
            'pickup_verification' => PickupVerificationMode::Off,
            'offline_max_skew_minutes' => 1440,
            'require_in_out_for_hourly_fees' => true,
        ]);
    }
}
