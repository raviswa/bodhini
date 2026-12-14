<?php

namespace App\Services\Attendance;

/**
 * Stable key for unique attendance_days rows per programme batch (legacy program keys still readable).
 */
class ProgrammeScopeKey
{
    public static function forBatch(int $batchId): string
    {
        return 'batch:'.$batchId;
    }

    public static function forProgram(int $programId): string
    {
        return 'program:'.$programId;
    }

    public static function forStaffProfile(int $staffProfileId): string
    {
        return 'staff_profile:'.$staffProfileId;
    }

    /**
     * Prefer batch scope when the participation is batch-bound.
     */
    public static function forParticipation(?int $batchId, int $programId): string
    {
        if ($batchId !== null) {
            return self::forBatch($batchId);
        }

        return self::forProgram($programId);
    }
}
