<?php

namespace App\Actions\Documents;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Inbox\NotifyWorkInbox;
use App\Enums\AuditAction;
use App\Enums\EmploymentType;
use App\Enums\EnrollmentStatus;
use App\Enums\Feature;
use App\Enums\OfficialDocumentRequestStatus as Status;
use App\Enums\OfficialDocumentTemplate as Template;
use App\Enums\PortalArea;
use App\Enums\Role;
use App\Exceptions\InvalidValueException;
use App\Models\OfficialDocumentRequest;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Notifications\OfficialDocumentRequestNotification;
use App\Services\Documents\OfficialDocuments;
use App\Services\Portal\PortalAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Take requests for certificates and letters and close them.
 */
class ManageOfficialDocumentRequest
{
    public function __construct(
        private PortalAccess $portal,
        private OfficialDocuments $documents,
        private RecordAuditEvent $auditor,
        private NotifyWorkInbox $workInbox,
    ) {}

    /**
     * Check whether this person may ask the working school for a staff letter.
     */
    public function mayRequestAsStaff(User $person): bool
    {
        if (current_school_id() === null || $person->isPortalOnly() || !$person->belongsToCurrentSchool()) {
            return false;
        }

        return $person->hasRole(Role::Teacher)
            || StaffProfile::query()->inSchool()->where('user_id', $person->id)->exists();
    }

    public function mayRequestForLearner(User $person, StudentRecord $enrollment): bool
    {
        return $this->portal->canRead($person, $enrollment)
            && $this->portal->areaIsOpen(PortalArea::Documents, $enrollment->school_id);
    }

    /**
     * Say why this enrollment cannot be used to ask for a document.
     *
     * Documents describe the enrollment the school shows for the child, so a
     * second enrollment at the same school would be answered with the wrong one.
     */
    public function learnerRefusal(StudentRecord $enrollment): ?string
    {
        $learner = $enrollment->user()->first();

        if ($learner === null || $learner->trashed()) {
            return 'Documents cannot be requested for this enrolment.';
        }

        $shown = StudentRecord::query()->inSchool($enrollment->school_id)
            ->where('user_id', $enrollment->user_id)
            ->orderByDesc('is_primary')
            ->orderByDesc('id')
            ->value('id');

        return $shown === $enrollment->id
            ? null
            : 'Ask for documents from the main enrolment at this school.';
    }

    /**
     * @return array<int, Template>
     */
    public function staffTemplates(User $person): array
    {
        $isIntern = StaffProfile::query()->inSchool()->where('user_id', $person->id)->first()?->employment_type === EmploymentType::Intern;

        return array_values(array_filter(
            Template::forStaff(),
            fn (Template $template): bool => $template !== Template::InternshipCertificate || $isIntern,
        ));
    }

    /**
     * @return array<int, Template>
     */
    public function learnerTemplates(StudentRecord $enrollment): array
    {
        return array_values(array_filter(
            Template::forLearners(),
            fn (Template $template): bool => $template !== Template::BonafideCertificate || $enrollment->status === EnrollmentStatus::Active,
        ));
    }

    /**
     * @throws InvalidValueException
     */
    public function requestAsStaff(User $person, Template $template, ?string $purpose = null): OfficialDocumentRequest
    {
        $schoolId = current_school_id();

        if ($schoolId === null || !$this->mayRequestAsStaff($person)) {
            throw new InvalidValueException('Only staff of this school can request a staff letter.');
        }

        if (!in_array($template, $this->staffTemplates($person), true)) {
            throw new InvalidValueException('You cannot request this document.');
        }

        return $this->create($schoolId, $person, null, $person, $template, $purpose);
    }

    /**
     * @throws InvalidValueException
     */
    public function requestForLearner(User $person, StudentRecord $enrollment, Template $template, ?string $purpose = null): OfficialDocumentRequest
    {
        if (!$this->mayRequestForLearner($person, $enrollment)) {
            throw new InvalidValueException('You cannot request documents for this student.');
        }

        $refusal = $this->learnerRefusal($enrollment);

        if ($refusal !== null) {
            throw new InvalidValueException($refusal);
        }

        if (!in_array($template, $this->learnerTemplates($enrollment), true)) {
            throw new InvalidValueException('You cannot request this document.');
        }

        return $this->create((int) $enrollment->school_id, $enrollment->user()->firstOrFail(), $enrollment, $person, $template, $purpose);
    }

    /**
     * The requests this person made, for themselves or for one enrollment.
     *
     * @return Builder<OfficialDocumentRequest>
     */
    public function madeBy(User $person, ?StudentRecord $enrollment = null): Builder
    {
        $query = OfficialDocumentRequest::query()->where('requested_by', $person->id);

        return $enrollment === null
            ? $query->inSchool()->whereNull('student_record_id')->where('subject_user_id', $person->id)
            : $query->inSchool($enrollment->school_id)->where('student_record_id', $enrollment->id);
    }

    /**
     * @throws InvalidValueException
     */
    public function cancel(OfficialDocumentRequest $request, User $person): OfficialDocumentRequest
    {
        if ($request->requested_by !== $person->id) {
            throw new InvalidValueException('Only the person who asked can take this request back.');
        }

        return $this->close($request, Status::Cancelled, $person);
    }

    /**
     * @throws InvalidValueException
     */
    public function decline(OfficialDocumentRequest $request, User $actor, string $reason): OfficialDocumentRequest
    {
        if (!$this->mayDecline($request, $actor)) {
            throw new InvalidValueException('You cannot decline this request.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidValueException('Say why the request is declined.');
        }

        $request = $this->close($request, Status::Declined, $actor, ['response' => $reason]);
        $requester = $request->requestedBy()->first();
        $subject = $request->subject()->first();
        $school = School::query()->findOrFail($request->school_id);

        if ($requester !== null && !$requester->trashed() && $this->documents->usableEmail($requester->email)) {
            Notification::route('mail', $requester->email)->notify(new OfficialDocumentRequestNotification(
                schoolName: (string) $school->name,
                replyTo: $this->documents->usableEmail($school->email) ? (string) $school->email : null,
                recipientName: (string) $requester->name,
                subject: 'Your request for '.$request->template->label().' was declined',
                message: $school->name.' could not issue the '.$request->template->label().' for '.$subject?->name.".\n\nReason: ".$reason,
                url: $request->student_record_id === null
                    ? route('my-documents.index')
                    : route('portal.documents.index', $request->student_record_id),
            ));
        }

        return $request;
    }

    /**
     * Mark the request sent, then deliver the document once that is saved.
     *
     * @param  callable(): void  $deliver
     *
     * @throws InvalidValueException
     */
    public function fulfil(OfficialDocumentRequest $request, User $actor, string $reference, string $sentTo, callable $deliver): OfficialDocumentRequest
    {
        if (!$this->mayIssue($request, $actor)) {
            throw new InvalidValueException('You cannot issue this document.');
        }

        return DB::transaction(function () use ($request, $actor, $reference, $sentTo, $deliver): OfficialDocumentRequest {
            $closed = $this->close($request, Status::Sent, $actor, ['reference' => $reference, 'sent_to' => $sentTo]);
            DB::afterCommit($deliver);

            return $closed;
        });
    }

    public function mayHandleAny(User $actor): bool
    {
        if (current_school_id() === null || $actor->isPortalOnly()) {
            return false;
        }

        return $this->handlesLearners($actor) || $this->handlesStaff($actor);
    }

    public function mayIssue(OfficialDocumentRequest $request, User $actor): bool
    {
        $subject = $request->subject()->first();

        if ($request->school_id !== current_school_id() || $subject === null || $subject->trashed()) {
            return false;
        }

        if ($request->template->isForStaff() !== ($request->student_record_id === null)) {
            return false;
        }

        if ($request->student_record_id !== null && $subject->studentRecord()->value('id') !== $request->student_record_id) {
            return false;
        }

        return $this->documents->mayIssue($actor, $subject, $request->template);
    }

    public function mayDecline(OfficialDocumentRequest $request, User $actor): bool
    {
        if ($request->school_id !== current_school_id() || !$this->mayHandleAny($actor)) {
            return false;
        }

        return $request->student_record_id === null ? $this->handlesStaff($actor) : $this->handlesLearners($actor);
    }

    /**
     * The requests of the working school this person looks after.
     *
     * @return Builder<OfficialDocumentRequest>
     */
    public function inbox(User $actor): Builder
    {
        $query = OfficialDocumentRequest::query()->inSchool();

        if (!$this->mayHandleAny($actor)) {
            return $query->whereRaw('1 = 0');
        }

        $learners = $this->handlesLearners($actor);
        $staff = $this->handlesStaff($actor);

        return match (true) {
            $learners && $staff => $query,
            $learners => $query->whereNotNull('student_record_id'),
            default => $query->whereNull('student_record_id'),
        };
    }

    private function handlesLearners(User $actor): bool
    {
        return $actor->can('update student');
    }

    private function handlesStaff(User $actor): bool
    {
        return $actor->can('update teacher')
            || (feature_enabled(Feature::StaffOperations) && $actor->can('update staff profile'));
    }

    /**
     * @throws InvalidValueException
     */
    private function create(int $schoolId, User $subject, ?StudentRecord $enrollment, User $requester, Template $template, ?string $purpose): OfficialDocumentRequest
    {
        $request = DB::transaction(function () use ($schoolId, $subject, $enrollment, $requester, $template, $purpose): OfficialDocumentRequest {
            User::query()->whereKey($requester->id)->lockForUpdate()->value('id');

            $waiting = OfficialDocumentRequest::query()->inSchool($schoolId)->pending()
                ->where('subject_user_id', $subject->id)
                ->where('requested_by', $requester->id)
                ->where('template', $template)
                ->exists();

            if ($waiting) {
                throw new InvalidValueException('You already asked for this. The school has not answered yet.');
            }

            $request = OfficialDocumentRequest::create([
                'school_id' => $schoolId,
                'subject_user_id' => $subject->id,
                'student_record_id' => $enrollment?->id,
                'requested_by' => $requester->id,
                'template' => $template,
                'purpose' => filled($purpose) ? trim((string) $purpose) : null,
            ]);

            $this->auditor->record(AuditAction::OfficialDocumentRequestChanged, $request, ['status' => Status::Pending->value, 'template' => $template->value], $requester, $schoolId);

            return $request;
        });

        $school = School::query()->findOrFail($schoolId);
        $this->workInbox->notify($request, $requester, $school->email);

        if ($this->documents->usableEmail($school->email)) {
            Notification::route('mail', $school->email)->notify(new OfficialDocumentRequestNotification(
                schoolName: (string) $school->name,
                replyTo: $this->documents->usableEmail($requester->email) ? (string) $requester->email : null,
                recipientName: '',
                subject: 'New request: '.$template->label().' for '.$subject->name,
                message: $requester->name.' asked for '.$template->label().' for '.$subject->name.'.'
                    .($request->purpose === null ? '' : "\n\nPurpose: ".$request->purpose),
                url: route('document-requests.show', $request),
            ));
        }

        return $request;
    }

    /**
     * @param  array<string, string|null>  $attributes
     *
     * @throws InvalidValueException
     */
    private function close(OfficialDocumentRequest $request, Status $status, User $actor, array $attributes = []): OfficialDocumentRequest
    {
        return DB::transaction(function () use ($request, $status, $actor, $attributes): OfficialDocumentRequest {
            $locked = OfficialDocumentRequest::query()->lockForUpdate()->findOrFail($request->id);

            if (!$locked->isPending()) {
                throw new InvalidValueException('This request is already closed.');
            }

            $locked->fill([
                ...$attributes,
                'status' => $status,
                'handled_by' => $actor->id,
                'handled_at' => now(),
            ])->save();

            $this->auditor->record(AuditAction::OfficialDocumentRequestChanged, $locked, ['status' => $status->value, 'template' => $locked->template->value], $actor, $locked->school_id);

            return $locked;
        });
    }
}
