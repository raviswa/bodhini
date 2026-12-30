<?php

namespace App\Livewire;

use App\Enums\ExperienceCertificateRole;
use App\Enums\OfficialDocumentTemplate;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\AppliesOfficialSignature;
use App\Livewire\Concerns\DeliversOfficialDocuments;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\School;
use App\Models\User;
use App\Services\Staff\ExperienceCertificate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fill in and download the experience certificate of a member of staff.
 */
class ExperienceCertificateForm extends Component
{
    use AppliesOfficialSignature;
    use DeliversOfficialDocuments;
    use DispatchesStatusNotifications;

    #[Locked]
    public User $staff;

    public string $fromDate = '';

    public string $toDate = '';

    public string $title = '';

    public string $designation = '';

    public string $role = '';

    public string $responsibilities = '';

    public string $reference = '';

    public string $issuedOn = '';

    public string $signatoryName = '';

    public string $signatoryDesignation = '';

    public function mount(): void
    {
        $certificates = app(ExperienceCertificate::class);
        $this->authorizeIssue($certificates);

        $profile = $certificates->profileOf($this->staff);
        $today = school_today();
        $actor = auth()->user();

        $this->fromDate = (string) $profile?->joined_on?->toDateString();
        $this->toDate = (string) $profile?->employmentEndedOn()?->toDateString();
        $this->title = $certificates->titleFor($this->staff);
        $this->designation = $certificates->designationOf($this->staff, $profile);

        $role = ExperienceCertificateRole::forJobTitle($this->designation);
        $this->role = $role->value;
        $this->responsibilities = $role->responsibilities();

        $this->issuedOn = $today->toDateString();
        $this->reference = $certificates->referenceFor($this->school(), $this->staff, $profile, $today);
        $this->signatoryName = (string) $actor->name;
        $actorJobTitle = trim((string) $certificates->profileOf($actor)?->job_title);
        $this->signatoryDesignation = $actorJobTitle === '' ? 'Principal' : $actorJobTitle;
        $this->fillSignature();
        $this->fillDelivery($this->school(), OfficialDocumentTemplate::ExperienceCertificate, $this->staff);
    }

    public function updatedRole(): void
    {
        $role = ExperienceCertificateRole::tryFrom($this->role);

        if ($role !== null) {
            $this->responsibilities = $role->responsibilities();
        }
    }

    public function generate(ExperienceCertificate $certificates): ?StreamedResponse
    {
        $this->authorizeIssue($certificates);
        $pdf = $this->issue($certificates);

        return $pdf === null ? null : $this->downloadDocument(OfficialDocumentTemplate::ExperienceCertificate, $this->staff, $this->reference, $pdf, $this->issuedMarksAudit);
    }

    public function emailDocument(ExperienceCertificate $certificates): void
    {
        $this->authorizeIssue($certificates);
        $this->validateDelivery(OfficialDocumentTemplate::ExperienceCertificate, $this->staff);
        $pdf = $this->issue($certificates);

        if ($pdf !== null) {
            $this->sendDocument($this->school(), OfficialDocumentTemplate::ExperienceCertificate, $this->staff, $this->reference, $pdf, $this->issuedMarksAudit);
        }
    }

    private function issue(ExperienceCertificate $certificates): ?string
    {
        foreach (['designation', 'responsibilities', 'reference', 'signatoryName', 'signatoryDesignation'] as $field) {
            $this->{$field} = trim($this->{$field});
        }

        $this->prepareSignature();

        $this->validate([
            'fromDate' => ['required', 'date_format:Y-m-d'],
            'toDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'title' => ['nullable', Rule::in(ExperienceCertificate::TITLES)],
            'designation' => ['required', 'string', 'max:150'],
            'role' => ['required', Rule::enum(ExperienceCertificateRole::class)],
            'responsibilities' => ['required', 'string', 'max:600'],
            'reference' => ['required', 'string', 'max:60'],
            'issuedOn' => ['required', 'date_format:Y-m-d'],
            'signatoryName' => $this->signatoryTextRules(),
            'signatoryDesignation' => $this->signatoryTextRules(),
        ], [
            'toDate.after_or_equal' => 'The to date cannot be before the from date.',
        ], [
            'fromDate' => 'from date',
            'toDate' => 'to date',
            'role' => 'kind of work',
            'reference' => 'reference number',
            'issuedOn' => 'certificate date',
            'signatoryName' => 'signatory name',
            'signatoryDesignation' => 'signatory designation',
        ]);

        try {
            $certificates->recordDates($this->staff, $this->fromDate, $this->toDate, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError(str_contains($exception->getMessage(), 'to date') ? 'toDate' : 'fromDate', $exception->getMessage());

            return null;
        }

        return $certificates->pdf([...$certificates->present($this->school(), $this->staff, $this->details()), ...$this->issuedMarks]);
    }

    public function render(ExperienceCertificate $certificates): View
    {
        $this->authorizeIssue($certificates);
        $preview = $this->signaturePreview();

        return view('livewire.experience-certificate-form', [
            'titles' => ExperienceCertificate::TITLES,
            'roles' => ExperienceCertificateRole::cases(),
            'signing' => $preview['signing'],
            'certificate' => [...$certificates->present($this->school(), $this->staff, $this->details(), embedLogo: false), ...$preview['marks']],
        ]);
    }

    private function authorizeIssue(ExperienceCertificate $certificates): void
    {
        abort_unless($certificates->mayIssue(auth()->user(), $this->staff), 403);
        $this->documentRequest(OfficialDocumentTemplate::ExperienceCertificate, $this->staff);
    }

    private function school(): School
    {
        $school = current_school();
        abort_if($school === null, 403);

        return $school;
    }

    /**
     * @return array{title: string, designation: string, from_date: string, to_date: string, responsibilities: string, reference: string, issued_on: string, signatory_name: string, signatory_designation: string}
     */
    private function details(): array
    {
        return [
            'title' => $this->title,
            'designation' => $this->designation,
            'from_date' => $this->fromDate,
            'to_date' => $this->toDate,
            'responsibilities' => $this->responsibilities,
            'reference' => $this->reference,
            'issued_on' => $this->issuedOn,
            'signatory_name' => $this->signatoryName,
            'signatory_designation' => $this->signatoryDesignation,
        ];
    }
}
