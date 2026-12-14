<?php

namespace App\Services\Attendance;

/**
 * Stable key for unique attendance_days rows per programme (and later batch).
 */
class ProgrammeScopeKey
{
    public static function forProgram(int $programId): string
    {
        return 'program:'.$programId;
    }

    public static function forStaffProfile(int $staffProfileId): string
    {
        return 'staff_profile:'.$staffProfileId;
    }
}
