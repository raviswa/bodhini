<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Enums\AttendanceEventType;
use App\Http\Controllers\Controller;
use App\Models\AttendanceEvent;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentAttendanceCalendar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentChildAttendanceController extends Controller
{
    public function __invoke(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        ParentAttendanceCalendar $calendar,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'days' => ['nullable', 'integer', 'min:1', 'max:93'],
        ]);

        $days = (int) ($validated['days'] ?? 14);
        $from = $validated['from'] ?? now()->subDays($days)->startOfDay()->toDateString();
        $to = $validated['to'] ?? now()->addDays(14)->toDateString();

        $report = $calendar->forEnrollment($studentRecord, $from, $to);

        $events = AttendanceEvent::query()
            ->where('school_id', $studentRecord->school_id)
            ->where('subject_type', 'student_record')
            ->where('subject_id', $studentRecord->id)
            ->where('recorded_at', '>=', $from)
            ->orderByDesc('recorded_at')
            ->limit(100)
            ->get(['event_type', 'recorded_at', 'programme_scope_key']);

        $checkIns = $events->where('event_type', AttendanceEventType::CheckIn)->count();
        $checkOuts = $events->where('event_type', AttendanceEventType::CheckOut)->count();

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'summary' => [
                'check_ins' => $checkIns,
                'check_outs' => $checkOuts,
                'from' => $report['from'],
                'to' => $report['to'],
            ],
            'days' => $report['days'],
            'leave_requests' => $report['leave_requests'],
            'events' => $events->map(fn (AttendanceEvent $event): array => [
                'type' => $event->event_type->value,
                'recorded_at' => $event->recorded_at->toIso8601String(),
                'scope' => $event->programme_scope_key,
            ]),
        ]);
    }
}
