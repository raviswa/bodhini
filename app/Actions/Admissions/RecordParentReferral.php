<?php

namespace App\Actions\Admissions;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Models\User;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Facades\DB;

/**
 * Turn a guardian's "refer a friend" into an admissions enquiry at one campus.
 *
 * One family has one open enquiry per campus: a second referral for the same
 * phone adds a note to the open enquiry instead of opening another.
 */
class RecordParentReferral
{
    public function __construct(
        private RecordAdmissionEnquiry $recordAdmissionEnquiry,
        private RecordAuditEvent $auditor,
        private ParentApiPhone $phones,
    ) {}

    /**
     * Returns the enquiry; check `wasRecentlyCreated` to tell a new one from an existing one.
     *
     * @param  array{contact_name: string, contact_phone: string, child_name?: string|null}  $attributes
     *
     * @throws InvalidValueException
     */
    public function record(User $guardian, School $school, array $attributes): AdmissionEnquiry
    {
        $phone = $this->phones->normalize($attributes['contact_phone']);

        if ($phone === '') {
            throw new InvalidValueException('A phone number is required to refer a friend.');
        }

        if ($guardian->phone !== null && $this->phones->normalize($guardian->phone) === $phone) {
            throw new InvalidValueException('You cannot refer your own phone number.');
        }

        return DB::transaction(function () use ($guardian, $school, $attributes, $phone): AdmissionEnquiry {
            $note = $this->referralNote($guardian);

            $enquiry = AdmissionEnquiry::query()
                ->open()
                ->where('school_id', $school->id)
                ->whereIn('contact_phone', $this->phones->variants($phone))
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($enquiry !== null) {
                $enquiry->forceFill([
                    'notes' => $enquiry->notes === null || $enquiry->notes === ''
                        ? $note
                        : $enquiry->notes."\n".$note,
                ])->save();
            } else {
                $enquiry = $this->recordAdmissionEnquiry->create($school, [
                    'source' => AdmissionEnquirySource::Referral,
                    'contact_name' => trim($attributes['contact_name']),
                    'contact_phone' => $phone,
                    'child_name' => filled($attributes['child_name'] ?? null) ? trim((string) $attributes['child_name']) : null,
                    'notes' => $note,
                ], $guardian);
            }

            $this->auditor->record(
                action: AuditAction::ParentReferralRecorded,
                subject: $enquiry,
                context: ['new_enquiry' => $enquiry->wasRecentlyCreated, 'guardian_id' => $guardian->id],
                actor: $guardian,
                school: $school,
            );

            return $enquiry;
        });
    }

    private function referralNote(User $guardian): string
    {
        return 'Referred by guardian #'.$guardian->id.' ('.($guardian->phone ?? 'no phone').').';
    }
}
