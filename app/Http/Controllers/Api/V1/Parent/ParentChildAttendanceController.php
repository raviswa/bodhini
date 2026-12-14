<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Enums\AttendanceEventType;
use App\Http\Controllers\Controller;
use App\Models\AttendanceEvent;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentChildAttendanceController extends Controller
{
    public function __invoke(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $days = (int) $request->integer('days', 14);
        $days = max(1, min($days, 31));

        $from = now()->subDays($days)->startOfDay();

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
                'from' => $from->toDateString(),
            ],
            'events' => $events->map(fn (AttendanceEvent $event): array => [
                'type' => $event->event_type->value,
                'recorded_at' => $event->recorded_at->toIso8601String(),
                'scope' => $event->programme_scope_key,
            ]),
        ]);
    }
}
