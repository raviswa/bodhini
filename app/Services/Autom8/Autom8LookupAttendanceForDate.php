<?php

namespace App\Services\Autom8;

use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceStatus;
use App\Enums\StudentGuardianLeaveStatus;
use App\Models\AttendanceDay;
use App\Models\AttendanceRecord;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Autom8LookupAttendanceForDate
{
    /**
     * @return array{status: string, checked_in_at: string|null, checked_out_at: string|null}
     */
    public function summary(StudentRecord $enrollment, string $date): array
    {
        $on = Carbon::parse($date)->toDateString();
        $days = $this->programmeDays($enrollment, $on);
        $checkedIn = $days->pluck('first_in_at')->filter()->sort()->first();
        $checkedOut = $days->pluck('last_out_at')->filter()->sort()->last();

        return [
            'status' => $this->status($enrollment, $on),
            'checked_in_at' => $checkedIn?->toIso8601String(),
            'checked_out_at' => $checkedOut?->toIso8601String(),
        ];
    }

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
            return $this->programmeStatus($this->programmeDays($enrollment, $on));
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

    /**
     * @return Collection<int, AttendanceDay>
     */
    private function programmeDays(StudentRecord $enrollment, string $on): Collection
    {
        return AttendanceDay::query()
            ->where('school_id', $enrollment->school_id)
            ->where('subject_type', 'student_record')
            ->where('subject_id', $enrollment->id)
            ->whereDate('attended_on', $on)
            ->get();
    }

    /**
     * @param  Collection<int, AttendanceDay>  $days
     */
    private function programmeStatus(Collection $days): string
    {
        if ($days->contains(fn (AttendanceDay $day): bool => in_array($day->status, [
            AttendanceDayStatus::Present,
            AttendanceDayStatus::Late,
            AttendanceDayStatus::StillOnPremises,
            AttendanceDayStatus::Partial,
        ], true))) {
            return 'present';
        }

        if ($days->contains(fn (AttendanceDay $day): bool => $day->status === AttendanceDayStatus::Absent)) {
            return 'absent';
        }

        return 'unmarked';
    }
}
