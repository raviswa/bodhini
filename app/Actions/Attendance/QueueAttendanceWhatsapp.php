<?php

namespace App\Actions\Attendance;

use App\Actions\Autom8\QueueGuardianWhatsapp;
use App\Enums\AttendanceEventType;
use App\Enums\StudentGuardianLeaveStatus;
use App\Models\AttendanceEvent;
use App\Models\School;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;

/**
 * Tell a child's guardians that the child checked in, checked out, or was absent.
 */
class QueueAttendanceWhatsapp
{
    public function __construct(private QueueGuardianWhatsapp $whatsapp) {}

    public function forProgrammeEvent(AttendanceEvent $event): void
    {
        if ($event->subject_type !== 'student_record') {
            return;
        }

        $enrollment = StudentRecord::query()->with('user')->find($event->subject_id);
        $school = School::query()->find($event->school_id);

        if ($enrollment === null || $school === null) {
            return;
        }

        $at = school_time($event->recorded_at, $school) ?? $event->recorded_at;
        $date = $at->format('j M Y');

        if ($event->event_type === AttendanceEventType::CheckIn || $event->event_type === AttendanceEventType::CheckOut) {
            $slug = $event->event_type === AttendanceEventType::CheckIn
                ? 'attendance_checked_in'
                : 'attendance_checked_out';

            $this->whatsapp->queue(
                $enrollment,
                $slug,
                ['time' => $at->format('g:i A')],
                $slug.':'.$event->id,
            );

            return;
        }

        if ($event->event_type !== AttendanceEventType::MarkAbsent) {
            return;
        }

        if (($event->meta['source'] ?? null) === 'guardian_leave') {
            return;
        }

        $this->absent($enrollment, $school, $at->toDateString(), $date);
    }

    public function absent(StudentRecord $enrollment, School $school, string $day, ?string $label = null): void
    {
        $leave = StudentGuardianLeaveRequest::query()
            ->where('student_record_id', $enrollment->id)
            ->where('status', StudentGuardianLeaveStatus::Confirmed)
            ->covering($day, $day)
            ->exists();

        if ($leave) {
            return;
        }

        $this->whatsapp->queue(
            $enrollment,
            'student_absent_alert',
            ['date' => $label ?? date('j M Y', strtotime($day))],
            'student_absent_alert:'.$enrollment->id.':'.$day,
        );
    }
}
