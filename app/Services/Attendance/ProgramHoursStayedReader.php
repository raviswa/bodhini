<?php

namespace App\Services\Attendance;

use App\Contracts\HoursStayedReader;
use App\Enums\AttendanceEventType;
use App\Models\AttendanceEvent;
use App\Models\ProgramBatch;
use Carbon\CarbonInterface;

class ProgramHoursStayedReader implements HoursStayedReader
{
    /**
     * @return array{
     *     total_minutes: int,
     *     pairs: list<array{in: string, out: string|null}>,
     *     incomplete: bool,
     *     programme_scope_key: string,
     * }
     */
    public function forProgram(
        int $organizationId,
        int $schoolId,
        int $studentRecordId,
        int $programId,
        CarbonInterface $day,
    ): array {
        $scopeKeys = ProgramBatch::query()
            ->where('program_id', $programId)
            ->pluck('id')
            ->map(fn (int $batchId): string => ProgrammeScopeKey::forBatch($batchId))
            ->push(ProgrammeScopeKey::forProgram($programId))
            ->all();

        $events = AttendanceEvent::query()
            ->where('organization_id', $organizationId)
            ->where('school_id', $schoolId)
            ->where('subject_type', 'student_record')
            ->where('subject_id', $studentRecordId)
            ->whereIn('programme_scope_key', $scopeKeys)
            ->whereDate('recorded_at', $day->toDateString())
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get();

        $pairs = [];
        $openIn = null;
        $total = 0;

        foreach ($events as $event) {
            if ($event->event_type === AttendanceEventType::CheckIn) {
                if ($openIn !== null) {
                    $pairs[] = ['in' => $openIn->toIso8601String(), 'out' => $event->recorded_at->toIso8601String()];
                    $total += max(0, (int) $openIn->diffInMinutes($event->recorded_at));
                }
                $openIn = $event->recorded_at;
            }

            if ($event->event_type === AttendanceEventType::CheckOut && $openIn !== null) {
                $pairs[] = ['in' => $openIn->toIso8601String(), 'out' => $event->recorded_at->toIso8601String()];
                $total += max(0, (int) $openIn->diffInMinutes($event->recorded_at));
                $openIn = null;
            }
        }

        if ($openIn !== null) {
            $pairs[] = ['in' => $openIn->toIso8601String(), 'out' => null];
        }

        $primaryScope = $events->first()?->programme_scope_key ?? ProgrammeScopeKey::forProgram($programId);

        return [
            'total_minutes' => $total,
            'pairs' => $pairs,
            'incomplete' => $openIn !== null,
            'programme_scope_key' => $primaryScope,
        ];
    }
}
