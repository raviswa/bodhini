<?php

namespace App\Services\Autom8;

use App\Enums\AttendanceStatus;
use App\Enums\StudentGuardianLeaveStatus;
use App\Models\AttendanceRecord;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use Carbon\Carbon;

class Autom8LookupAttendanceForDate
{
    public function status(StudentRecord $enrollment, string $date): string
    {
        $on = Carbon::parse($date)->toDateString();

        $hasLeave = StudentGuardianLeaveRequest::query()
            ->where('student_record_id', $enrollment->id)
            ->where('status', StudentGuardianLeaveStatus::Confirmed)
            ->covering($on, $on)
            ->exists();

        if ($hasLeave) {
            return 'leave';
        }

        $record = AttendanceRecord::query()
            ->where('student_record_id', $enrollment->id)
            ->where('school_id', $enrollment->school_id)
            ->whereDate('attended_on', $on)
            ->orderByDesc('id')
            ->first();

        if ($record === null || $record->status === AttendanceStatus::NotRecorded) {
            return 'unmarked';
        }

        if ($record->status === AttendanceStatus::Excused) {
            return 'leave';
        }

        if ($record->status === AttendanceStatus::Absent) {
            return 'absent';
        }

        if ($record->status->countsAsPresent()) {
            return 'present';
        }

        return 'unmarked';
    }
}
