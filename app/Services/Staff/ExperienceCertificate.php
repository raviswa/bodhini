<?php

namespace App\Services\Staff;

use App\Actions\Staff\ManageStaffProfile;
use App\Enums\EmploymentType;
use App\Enums\Feature;
use App\Enums\OfficialDocumentTemplate;
use App\Enums\Role;
use App\Enums\StaffDesignation;
use App\Exceptions\InvalidValueException;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Documents\OfficialDocumentRenderer;
use App\Services\Print\PrintService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Build the experience certificate of a member of staff.
 */
class ExperienceCertificate
{
    /**
     * The titles a certificate may put before a name.
     *
     * @var array<int, string>
     */
    public const array TITLES = OfficialDocumentRenderer::TITLES;

    public function __construct(
        private ManageStaffProfile $staffProfiles,
        private OfficialDocumentRenderer $renderer,
    ) {}

    /**
     * Check whether the actor may issue a certificate for this person here.
     *
     * Somebody who has left keeps their employment record after their access
     * ends, so the record alone is enough for whoever manages staff records.
     */
    public function mayIssue(User $actor, User $staff): bool
    {
        $profile = $this->profileOf($staff);

        if ($profile !== null && feature_enabled(Feature::StaffOperations) && Gate::forUser($actor)->allows('update', $profile)) {
            return true;
        }

        if (!$staff->belongsToCurrentSchool()) {
            return false;
        }

        $isStaff = $profile !== null || $staff->hasRole(Role::Teacher);

        return $isStaff && Gate::forUser($actor)->allows('update', [$staff, 'teacher']);
    }

    public function profileOf(User $staff): ?StaffProfile
    {
        return StaffProfile::query()->inSchool()->where('user_id', $staff->id)->first();
    }

    public function titleFor(User $staff): string
    {
        return $this->renderer->titleFor($staff);
    }

    public function designationOf(User $staff, ?StaffProfile $profile): string
    {
        $jobTitle = trim((string) $profile?->job_title);

        return $jobTitle === '' ? StaffDesignation::Teacher->label() : $jobTitle;
    }

    public function referenceFor(School $school, User $staff, ?StaffProfile $profile, Carbon $issuedOn): string
    {
        return $this->renderer->reference($school, OfficialDocumentTemplate::ExperienceCertificate, $this->numberOf($staff, $profile), $issuedOn);
    }

    public function numberOf(User $staff, ?StaffProfile $profile): string
    {
        $staffNumber = trim((string) $profile?->staff_number);

        return $staffNumber === ''
            ? str_pad((string) ($profile?->id ?? $staff->id), 3, '0', STR_PAD_LEFT)
            : $staffNumber;
    }

    /**
     * Keep the certified dates on the person's employment record.
     *
     * @throws InvalidValueException when the dates cannot stand
     */
    public function recordDates(User $staff, string $fromDate, string $toDate, ?User $actor = null): StaffProfile
    {
        $profile = $this->profileOf($staff);

        if ($profile === null) {
            return $this->staffProfiles->create([
                'user_id' => $staff->id,
                'job_title' => $this->designationOf($staff, null),
                'employment_type' => EmploymentType::FullTime->value,
                'joined_on' => $fromDate,
                'last_working_on' => $toDate,
            ], $actor);
        }

        return $this->staffProfiles->recordEmploymentDates($profile, $fromDate, $toDate, $actor);
    }

    /**
     * Build what the certificate shows.
     *
     * @param  array{title: string, designation: string, from_date: string, to_date: string, responsibilities: string, reference: string, issued_on: string, signatory_name: string, signatory_designation: string}  $details
     * @return array<string, string|null>
     */
    public function present(School $school, User $staff, array $details, bool $embedLogo = true): array
    {
        return [
            ...$this->renderer->letterhead($school, $embedLogo),
            'reference' => trim($details['reference']),
            'issuedOn' => $this->renderer->formatDate($details['issued_on']),
            'employee' => trim($details['title'].' '.$staff->name),
            'designation' => trim($details['designation']),
            'fromDate' => $this->renderer->formatDate($details['from_date']),
            'toDate' => $this->renderer->formatDate($details['to_date']),
            'responsibilities' => rtrim(trim($details['responsibilities']), '. '),
            'signatoryName' => trim($details['signatory_name']),
            'signatoryDesignation' => trim($details['signatory_designation']),
        ];
    }

    /**
     * Render the certificate as a PDF.
     *
     * @param  array<string, string|null>  $certificate
     */
    public function pdf(array $certificate): string
    {
        return PrintService::render(
            'print.experience-certificate',
            ['certificate' => $certificate],
            ['paper' => 'a4', 'orientation' => 'portrait', 'title' => 'Experience Certificate'],
        );
    }

    public function fileName(User $staff): string
    {
        return $this->renderer->fileName(OfficialDocumentTemplate::ExperienceCertificate, $staff);
    }
}
