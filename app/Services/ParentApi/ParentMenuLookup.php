<?php

namespace App\Services\ParentApi;

use App\Enums\IncidentCategory;
use App\Enums\IncidentParticipantRole;
use App\Enums\ProgramFeeKind;
use App\Enums\StudentFeeLedgerEntryType;
use App\Enums\StudentGuardianLeaveStatus;
use App\Models\Incident;
use App\Models\PortalRequest;
use App\Models\StudentFeeLedgerEntry;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use DateTimeInterface;

/**
 * Parent-visible leave decisions, injury notes, family requests, and extended-hours charges.
 */
class ParentMenuLookup
{
    /**
     * @return list<array<string, mixed>>
     */
    public function leaveRequests(StudentRecord $enrollment): array
    {
        return StudentGuardianLeaveRequest::query()
            ->where('student_record_id', $enrollment->id)
            ->orderByDesc('leave_date')
            ->limit(50)
            ->get()
            ->map(fn (StudentGuardianLeaveRequest $leave): array => [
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
            ])
            ->values()
            ->all();
    }

    /**
     * Reviewed injury notes only. Safeguarding and unreviewed drafts stay with staff.
     *
     * @return list<array<string, mixed>>
     */
    public function injuryNotes(StudentRecord $enrollment): array
    {
        return Incident::query()
            ->where('school_id', $enrollment->school_id)
            ->where('category', IncidentCategory::Injury)
            ->where('is_restricted', false)
            ->whereNotNull('parent_note_reviewed_at')
            ->whereNotNull('parent_note')
            ->where('parent_note', '!=', '')
            ->whereHas('participants', function ($query) use ($enrollment): void {
                $query->whereIn('role', [IncidentParticipantRole::Subject, IncidentParticipantRole::AffectedParty])
                    ->where(function ($query) use ($enrollment): void {
                        $query->where('student_record_id', $enrollment->id)
                            ->orWhere(function ($query) use ($enrollment): void {
                                $query->whereNull('student_record_id')
                                    ->where('user_id', $enrollment->user_id);
                            });
                    });
            })
            ->orderByDesc('occurred_at')
            ->limit(30)
            ->get()
            ->filter(fn (Incident $incident): bool => $incident->parentNoteIsShared())
            ->map(fn (Incident $incident): array => [
                'id' => $incident->id,
                'date' => $incident->occurred_at->toDateString(),
                'parent_note' => (string) $incident->parent_note,
                'reviewed_at' => $incident->parent_note_reviewed_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function familyRequests(StudentRecord $enrollment): array
    {
        return PortalRequest::query()
            ->where('school_id', $enrollment->school_id)
            ->where('student_record_id', $enrollment->id)
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (PortalRequest $request): array => [
                'id' => $request->id,
                'type' => $request->type->value,
                'subject' => (string) $request->subject,
                'message' => $request->message,
                'status' => $request->status->value,
                'response' => $request->status->isOpen() ? null : $request->response,
                'answered_at' => $request->answered_at?->toIso8601String(),
                'asked_at' => $request->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function extendedHoursCharges(StudentRecord $enrollment): array
    {
        $charges = StudentFeeLedgerEntry::query()
            ->with('feeTemplate')
            ->where('student_record_id', $enrollment->id)
            ->where('entry_type', StudentFeeLedgerEntryType::Charge)
            ->whereDoesntHave('reversals')
            ->orderByDesc('effective_on')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->filter(function (StudentFeeLedgerEntry $entry): bool {
                $context = $this->context($entry);
                $kind = $context['fee_kind'] ?? $entry->feeTemplate?->getAttribute('fee_kind');

                if ($kind instanceof ProgramFeeKind) {
                    $kind = $kind->value;
                }

                return $kind === ProgramFeeKind::HourlyExtended->value;
            })
            ->take(20);

        $rows = [];

        foreach ($charges as $entry) {
            $context = $this->context($entry);
            $effectiveOn = $entry->getAttribute('effective_on');

            $rows[] = [
                'id' => $entry->id,
                'date' => $effectiveOn instanceof DateTimeInterface ? $effectiveOn->format('Y-m-d') : (is_string($effectiveOn) ? $effectiveOn : null),
                'amount' => number_format($entry->amount_paise / 100, 2, '.', ''),
                'amount_paise' => (int) $entry->amount_paise,
                'description' => (string) $entry->description,
                'minutes_billed' => isset($context['minutes_billed']) ? (int) $context['minutes_billed'] : null,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function context(StudentFeeLedgerEntry $entry): array
    {
        $context = $entry->getAttribute('context');

        if (is_string($context)) {
            $decoded = json_decode($context, true);
            $context = is_array($decoded) ? $decoded : [];
        }

        return is_array($context) ? $context : [];
    }
}
