<?php

namespace App\Services\ParentApi;

use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceStatus;
use App\Enums\StudentGuardianLeaveStatus;
use App\Models\AttendanceDay;
use App\Models\AttendanceRecord;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Day-by-day attendance and absence requests a guardian may read.
 */
class ParentAttendanceCalendar
{
    /**
     * @return array{from: string, to: string, days: list<array<string, mixed>>, leave_requests: list<array<string, mixed>>}
     */
    public function forEnrollment(StudentRecord $enrollment, string $from, string $to): array
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }

        if ($start->diffInDays($end) > 92) {
            $end = $start->copy()->addDays(92);
        }

        $fromDate = $start->toDateString();
        $toDate = $end->toDateString();

        $daily = AttendanceRecord::query()
            ->where('student_record_id', $enrollment->id)
            ->where('register_key', 'daily')
            ->whereDate('attended_on', '>=', $fromDate)
            ->whereDate('attended_on', '<=', $toDate)
            ->get()
            ->keyBy(fn (AttendanceRecord $record): string => $record->attended_on->toDateString());

        $programmeDays = AttendanceDay::query()
            ->where('school_id', $enrollment->school_id)
            ->where('subject_type', 'student_record')
            ->where('subject_id', $enrollment->id)
            ->whereDate('attended_on', '>=', $fromDate)
            ->whereDate('attended_on', '<=', $toDate)
            ->get()
            ->groupBy(fn (AttendanceDay $day): string => $day->attended_on->toDateString());

        $leaves = StudentGuardianLeaveRequest::query()
            ->where('student_record_id', $enrollment->id)
            ->covering($fromDate, $toDate)
            ->orderBy('leave_date')
            ->get();

        $days = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $on = $cursor->toDateString();
            $leave = $this->leaveForDay($leaves, $on);
            $status = $this->statusForDay($daily->get($on), $programmeDays->get($on), $leave);

            $programme = $programmeDays->get($on);
            $checkedIn = $programme?->pluck('first_in_at')->filter()->sort()->first();
            $checkedOut = $programme?->pluck('last_out_at')->filter()->sort()->last();

            $days[] = [
                'date' => $on,
                'status' => $status,
                'leave_status' => $leave?->status->value,
                'leave_note' => $leave?->note,
                'checked_in_at' => $checkedIn?->toIso8601String(),
                'checked_out_at' => $checkedOut?->toIso8601String(),
            ];

            $cursor->addDay();
        }

        return [
            'from' => $fromDate,
            'to' => $toDate,
            'days' => $days,
            'leave_requests' => $leaves->map(fn (StudentGuardianLeaveRequest $leave): array => [
                'id' => $leave->id,
                'leave_date' => $leave->leave_date->toDateString(),
                'leave_until' => $leave->leave_until->toDateString(),
                'note' => $leave->note,
                'status' => $leave->status->value,
                'decision' => match ($leave->status) {
                    StudentGuardianLeaveStatus::Confirmed => 'accepted',
                    StudentGuardianLeaveStatus::Rejected => 'declined',
                    default => 'pending',
                },
            ])->values()->all(),
        ];
    }

    /**
     * Prefer a live pending or confirmed request over an older rejected one.
     *
     * @param  Collection<int, StudentGuardianLeaveRequest>  $leaves
     */
    private function leaveForDay(Collection $leaves, string $on): ?StudentGuardianLeaveRequest
    {
        $covering = $leaves->filter(fn (StudentGuardianLeaveRequest $row): bool => $row->covers($on));

        return $covering->first(fn (StudentGuardianLeaveRequest $row): bool => $row->status === StudentGuardianLeaveStatus::Pending)
            ?? $covering->first(fn (StudentGuardianLeaveRequest $row): bool => $row->status === StudentGuardianLeaveStatus::Confirmed)
            ?? $covering->first();
    }

    /**
     * @param  Collection<int, AttendanceDay>|null  $programmeDays
     */
    private function statusForDay(?AttendanceRecord $daily, ?Collection $programmeDays, ?StudentGuardianLeaveRequest $leave): string
    {
        if ($daily !== null && $daily->status !== AttendanceStatus::NotRecorded) {
            return $daily->status === AttendanceStatus::Excused ? 'leave' : $daily->status->value;
        }

        if ($programmeDays !== null && $programmeDays->isNotEmpty()) {
            if ($programmeDays->contains(fn (AttendanceDay $day): bool => in_array($day->status, [
                AttendanceDayStatus::Present,
                AttendanceDayStatus::Late,
                AttendanceDayStatus::StillOnPremises,
                AttendanceDayStatus::Partial,
            ], true))) {
                return 'present';
            }

            if ($programmeDays->contains(fn (AttendanceDay $day): bool => $day->status === AttendanceDayStatus::Absent)) {
                return $leave?->status === StudentGuardianLeaveStatus::Confirmed ? 'leave' : 'absent';
            }
        }

        if ($leave?->status === StudentGuardianLeaveStatus::Confirmed) {
            return 'leave';
        }

        if ($leave?->status === StudentGuardianLeaveStatus::Pending) {
            return 'pending_leave';
        }

        return 'unmarked';
    }
}
