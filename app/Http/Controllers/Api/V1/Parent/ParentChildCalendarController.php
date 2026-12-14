<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\Calendar\SchoolCalendar;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\School\SchoolContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentChildCalendarController extends Controller
{
    public function __invoke(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        SchoolCalendar $calendar,
        SchoolContext $schoolContext,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $schoolContext->set($studentRecord->school, remember: false);

        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->addMonth()->endOfMonth()->toDateString();

        $events = $calendar->between($from, $to, $studentRecord->user);

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'data' => $events->map(fn ($event): array => [
                'title' => $event->title,
                'starts_at' => $event->starts_at->toIso8601String(),
                'ends_at' => $event->ends_at?->toIso8601String(),
                'type' => $event->type->value,
            ]),
        ]);
    }
}
