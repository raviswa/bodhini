<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceKind;
use App\Enums\AttendanceStatus;
use App\Models\AttendanceDay;
use App\Models\AttendanceRecord;

/**
 * Feed legacy daily registers from programme attendance projections (feed-only).
 */
class LegacyProgramAttendanceMirror
{
    public function sync(AttendanceDay $day): void
    {
        if ($day->subject_type !== 'student_record' || $day->program_id === null) {
            return;
        }

        $status = $this->mapStatus($day->status);

        if ($status === null) {
            return;
        }

        $registerKey = 'program:'.$day->program_id;

        $yearId = current_academic_year_id();

        if ($yearId === null) {
            return;
        }

        AttendanceRecord::query()->updateOrCreate(
            [
                'school_id' => $day->school_id,
                'student_record_id' => $day->subject_id,
                'attended_on' => $day->attended_on->toDateString(),
                'register_key' => $registerKey,
            ],
            [
                'kind' => AttendanceKind::Daily,
                'status' => $status,
                'source' => 'scanner',
                'academic_year_id' => $yearId,
                'recorded_at' => now(),
            ],
        );
    }

    private function mapStatus(AttendanceDayStatus $status): ?AttendanceStatus
    {
        return match ($status) {
            AttendanceDayStatus::Present, AttendanceDayStatus::StillOnPremises => AttendanceStatus::Present,
            AttendanceDayStatus::Absent => AttendanceStatus::Absent,
            AttendanceDayStatus::Late => AttendanceStatus::Late,
            AttendanceDayStatus::Partial => AttendanceStatus::LeftEarly,
            AttendanceDayStatus::NotRecorded => null,
        };
    }
}
