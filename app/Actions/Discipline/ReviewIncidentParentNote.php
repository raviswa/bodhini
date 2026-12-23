<?php

namespace App\Actions\Discipline;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Autom8\QueueGuardianWhatsapp;
use App\Enums\AuditAction;
use App\Enums\IncidentParticipantRole;
use App\Exceptions\InvalidValueException;
use App\Models\Incident;
use App\Models\IncidentParticipant;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keep a note for parents on an injury case, and send it only after staff review it.
 *
 * Safeguarding and other restricted cases never leave the school.
 */
class ReviewIncidentParentNote
{
    public function __construct(
        private RecordAuditEvent $auditor,
        private QueueGuardianWhatsapp $whatsapp,
    ) {}

    /**
     * Save a draft that parents have not been told about.
     *
     * @throws InvalidValueException
     */
    public function draft(Incident $incident, string $note, ?User $actor = null): Incident
    {
        return DB::transaction(function () use ($incident, $note, $actor): Incident {
            $locked = $this->locked($incident);
            $this->assertShareable($locked);

            if ($locked->parent_note_reviewed_at !== null) {
                throw new InvalidValueException('This parent note has already been reviewed and sent.');
            }

            $locked->parent_note = trim($note);
            $locked->save();

            $this->auditor->record(
                AuditAction::IncidentParentNoteDrafted,
                $locked,
                ['incident_id' => $locked->id],
                $actor,
            );

            return $locked->refresh();
        });
    }

    /**
     * Mark the parent note as reviewed and tell the injured child's guardians.
     *
     * @throws InvalidValueException
     */
    public function review(Incident $incident, string $note, ?User $actor = null): Incident
    {
        return DB::transaction(function () use ($incident, $note, $actor): Incident {
            $locked = $this->locked($incident);
            $this->assertShareable($locked);

            if ($locked->parent_note_reviewed_at !== null) {
                throw new InvalidValueException('This parent note has already been reviewed and sent.');
            }

            $note = trim($note);

            if ($note === '') {
                throw new InvalidValueException('Write the note for parents before you send it.');
            }

            $enrollments = $this->injuredChildren($locked);

            if ($enrollments === []) {
                throw new InvalidValueException('Name the injured child on this case before you send a note to parents.');
            }

            $reviewer = $actor ?? auth()->user();

            if (!$reviewer instanceof User) {
                throw new InvalidValueException('A staff member has to review this note before it is sent.');
            }

            $locked->parent_note = $note;
            $locked->parent_note_reviewed_at = now();
            $locked->parent_note_reviewed_by = $reviewer->id;
            $locked->save();

            $this->auditor->record(
                AuditAction::IncidentParentNoteReviewed,
                $locked,
                ['incident_id' => $locked->id],
                $reviewer,
            );

            $reviewed = $locked->refresh();

            DB::afterCommit(function () use ($reviewed, $enrollments): void {
                $this->notifyGuardians($reviewed, $enrollments);
            });

            return $reviewed;
        });
    }

    /**
     * @throws InvalidValueException
     */
    private function locked(Incident $incident): Incident
    {
        return Incident::query()->lockForUpdate()->findOrFail($incident->getKey());
    }

    /**
     * @throws InvalidValueException
     */
    private function assertShareable(Incident $incident): void
    {
        if (!$incident->category->canShareParentNote() || $incident->is_restricted || $incident->category->isRestricted()) {
            throw new InvalidValueException('Only an injury case can have a note for parents.');
        }
    }

    /**
     * @return list<StudentRecord>
     */
    private function injuredChildren(Incident $incident): array
    {
        $participants = $incident->participants()
            ->whereIn('role', [IncidentParticipantRole::Subject, IncidentParticipantRole::AffectedParty])
            ->get();

        $enrollments = [];

        foreach ($participants as $participant) {
            $enrollment = $this->enrollmentFor($incident, $participant);

            if ($enrollment !== null && !isset($enrollments[$enrollment->id])) {
                $enrollments[$enrollment->id] = $enrollment;
            }
        }

        return array_values($enrollments);
    }

    private function enrollmentFor(Incident $incident, IncidentParticipant $participant): ?StudentRecord
    {
        if ($participant->student_record_id !== null) {
            return StudentRecord::query()
                ->where('school_id', $incident->school_id)
                ->find($participant->student_record_id);
        }

        if ($participant->user_id === null) {
            return null;
        }

        return StudentRecord::query()
            ->where('school_id', $incident->school_id)
            ->where('user_id', $participant->user_id)
            ->latest('id')
            ->first();
    }

    /**
     * @param  list<StudentRecord>  $enrollments
     */
    private function notifyGuardians(Incident $incident, array $enrollments): void
    {
        if (!$incident->parentNoteIsShared()) {
            return;
        }

        foreach ($enrollments as $enrollment) {
            $this->whatsapp->queue(
                $enrollment,
                'injury_parent_note',
                [
                    'date' => $incident->occurred_at->format('j M Y'),
                    'parent_note' => (string) $incident->parent_note,
                ],
                'injury_parent_note:'.$incident->id.':'.$enrollment->id,
            );
        }
    }
}
