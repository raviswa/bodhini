<?php

namespace App\Actions\Admissions;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Identity\ChangeGuardianLink;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\AuditAction;
use App\Enums\Role;
use App\Exceptions\AdmissionParentProvisionException;
use App\Exceptions\InvalidValueException;
use App\Models\AdmissionEnquiry;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Parent\ParentService;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Give an admitted enquiry's contact a guardian account.
 *
 * Only an admitted enquiry gets one. A phone that already belongs to a
 * guardian is never linked to a child here: staff must choose the link.
 */
class ProvisionParentFromAdmissionEnquiry
{
    public function __construct(
        private ParentService $parents,
        private ParentApiPhone $phones,
        private ChangeGuardianLink $guardianLinks,
        private RecordAuditEvent $auditor,
    ) {}

    /**
     * @throws InvalidValueException when the enquiry is not admitted, has no phone, or needs staff to link a guardian
     */
    public function provision(AdmissionEnquiry $enquiry, ?User $actor = null): User
    {
        if ($enquiry->status !== AdmissionEnquiryStatus::Admitted) {
            throw new AdmissionParentProvisionException('A guardian account is created only once the enquiry is admitted.', 'not_admitted');
        }

        $phone = $this->phones->normalize((string) $enquiry->contact_phone);

        if ($phone === '') {
            throw new AdmissionParentProvisionException('This enquiry has no phone number, so no guardian account can be created.', 'missing_phone');
        }

        $matches = User::query()
            ->whereIn('phone', $this->phones->variants($phone))
            ->role(Role::Parent->value)
            ->whereHas('parentRecord')
            ->count();

        if ($matches > 1) {
            throw new AdmissionParentProvisionException('More than one guardian already uses this phone number. Link the right guardian to the child by hand.', 'ambiguous');
        }

        if ($matches === 1) {
            throw new AdmissionParentProvisionException('A guardian already uses this phone number. Link them to the child by hand instead of creating a second account.', 'existing_parent');
        }

        $actor ??= auth()->user();

        return DB::transaction(function () use ($enquiry, $phone, $actor): User {
            $parent = $this->createParent($enquiry, $phone);
            $learner = $this->admittedLearner($enquiry);
            $linked = false;

            if ($learner !== null && $actor !== null) {
                $this->guardianLinks->link($parent, $learner, $actor);
                $linked = true;
            }

            if ($learner === null) {
                $enquiry->forceFill(['converted_user_id' => $parent->getKey()])->save();
            }

            $this->auditor->record(
                action: AuditAction::AdmissionEnquiryParentProvisioned,
                subject: $enquiry,
                context: ['parent_id' => $parent->getKey(), 'learner_id' => $learner?->getKey(), 'linked' => $linked],
                actor: $actor,
                school: $enquiry->school_id,
            );

            return $parent;
        });
    }

    /**
     * @throws AdmissionParentProvisionException when the email is already taken by someone this school cannot reuse
     */
    private function createParent(AdmissionEnquiry $enquiry, string $phone): User
    {
        try {
            return $this->parents->createParent([
                'name' => Str::limit((string) $enquiry->contact_name, 100, ''),
                'email' => $enquiry->contact_email ?: $this->placeholderEmail($phone),
                'phone' => $phone,
                'school_id' => $enquiry->school_id,
            ]);
        } catch (ValidationException $exception) {
            throw new AdmissionParentProvisionException(
                'The guardian account could not be created: '.collect($exception->errors())->flatten()->first(),
                'email_conflict',
            );
        }
    }

    /**
     * Accounts need an email, and a walk-in or WhatsApp lead may not have one.
     */
    private function placeholderEmail(string $phone): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'example.com';

        return 'guardian.'.ltrim($phone, '+').'@'.$host;
    }

    /**
     * Get the child the enquiry was converted into, when staff recorded one.
     */
    private function admittedLearner(AdmissionEnquiry $enquiry): ?User
    {
        if ($enquiry->converted_user_id === null) {
            return null;
        }

        $isLearner = StudentRecord::query()
            ->where('school_id', $enquiry->school_id)
            ->where('user_id', $enquiry->converted_user_id)
            ->exists();

        return $isLearner ? User::query()->find($enquiry->converted_user_id) : null;
    }
}
