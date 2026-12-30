<?php

namespace App\Livewire;

use App\Enums\OfficialDocumentTemplate;
use App\Livewire\Concerns\AppliesOfficialSignature;
use App\Livewire\Concerns\DeliversOfficialDocuments;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\School;
use App\Models\User;
use App\Services\Documents\OfficialDocumentRenderer;
use App\Services\Documents\OfficialDocuments;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fill in, download, or email a certificate or letter.
 */
class OfficialDocumentForm extends Component
{
    use AppliesOfficialSignature;
    use DeliversOfficialDocuments;
    use DispatchesStatusNotifications;

    #[Locked]
    public User $person;

    #[Locked]
    public string $template;

    /** @var array<string, string|null> */
    public array $values = [];

    public string $reference = '';

    public string $issuedOn = '';

    public string $signatoryName = '';

    public string $signatoryDesignation = '';

    public function mount(): void
    {
        $documents = app(OfficialDocuments::class);
        $renderer = app(OfficialDocumentRenderer::class);
        $template = $this->authorizedTemplate($documents);
        $today = school_today();
        $actor = auth()->user();

        $this->values = $documents->defaults($template, $this->person);
        $this->issuedOn = $today->toDateString();
        $this->reference = $renderer->reference($this->school(), $template, $documents->numberOf($this->person, $template), $today);
        $this->signatoryName = (string) $actor->name;
        $this->signatoryDesignation = $renderer->signatoryDesignationOf($actor);
        $this->fillSignature();
        $this->fillDelivery($this->school(), $template, $this->person);

        $request = $this->documentRequest($template, $this->person);

        if ($request !== null) {
            if (array_key_exists('purpose', $this->values)) {
                $this->values['purpose'] = (string) $request->purpose;
            }

            $requester = $request->requestedBy()->first();

            if (array_key_exists('guardian', $this->values) && $requester !== null && $requester->id !== $this->person->id) {
                $this->values['guardian'] = (string) $requester->name;
            }
        }
    }

    public function updatedValues(mixed $value, string $key): void
    {
        if ($key !== 'period' || $this->template !== OfficialDocumentTemplate::FeeCertificate->value) {
            return;
        }

        $dates = app(OfficialDocuments::class)->periodDates((string) $value);

        if ($dates !== null) {
            [$this->values['from'], $this->values['to']] = $dates;
        }
    }

    public function chooseRecipient(int $index, OfficialDocuments $documents): void
    {
        $this->pickRecipient($this->authorizedTemplate($documents), $this->person, $index);
    }

    public function generate(OfficialDocuments $documents): ?StreamedResponse
    {
        $template = $this->authorizedTemplate($documents);
        $pdf = $this->issue($documents, $template);

        return $pdf === null ? null : $this->downloadDocument($template, $this->person, $this->reference, $pdf, $this->issuedMarksAudit);
    }

    public function emailDocument(OfficialDocuments $documents): void
    {
        $template = $this->authorizedTemplate($documents);
        $this->validateDelivery($template, $this->person);
        $pdf = $this->issue($documents, $template);

        if ($pdf !== null) {
            $this->sendDocument($this->school(), $template, $this->person, $this->reference, $pdf, $this->issuedMarksAudit);
        }
    }

    public function render(OfficialDocuments $documents): View
    {
        $template = $this->authorizedTemplate($documents);
        $preview = $this->signaturePreview();

        return view('livewire.official-document-form', [
            'kind' => $template,
            'fields' => $documents->fields($template, $this->person),
            'refusal' => $documents->refusal($this->person, $template),
            'recipients' => $this->deliveryRecipients($template, $this->person),
            'signing' => $preview['signing'],
            'document' => [...$documents->present($this->school(), auth()->user(), $this->person, $template, $this->cleanValues($documents, $template), $this->issueDetails(), embedLogo: false), ...$preview['marks']],
        ]);
    }

    private function issue(OfficialDocuments $documents, OfficialDocumentTemplate $template): ?string
    {
        $refusal = $documents->refusal($this->person, $template);

        if ($refusal !== null) {
            $this->addError('document', $refusal);

            return null;
        }

        $this->values = $this->cleanValues($documents, $template);
        $this->reference = trim($this->reference);
        $this->signatoryName = trim($this->signatoryName);
        $this->signatoryDesignation = trim($this->signatoryDesignation);
        $this->prepareSignature();

        $rules = [
            'reference' => ['required', 'string', 'max:60'],
            'issuedOn' => ['required', 'date_format:Y-m-d'],
            'signatoryName' => $this->signatoryTextRules(),
            'signatoryDesignation' => $this->signatoryTextRules(),
        ];
        $attributes = [
            'reference' => 'reference number',
            'issuedOn' => 'document date',
            'signatoryName' => 'signatory name',
            'signatoryDesignation' => 'signatory designation',
        ];

        foreach ($documents->fields($template, $this->person) as $field) {
            $name = 'values.'.$field['key'];
            $attributes[$name] = mb_strtolower($field['label']);
            $rules[$name] = [
                $field['required'] ? 'required' : 'nullable',
                ...match ($field['type']) {
                    'date' => ['date_format:Y-m-d'],
                    'money' => ['numeric', 'min:0', 'max:99999999'],
                    'number' => ['numeric', 'min:0', 'max:10000'],
                    'select' => [Rule::in(array_map('strval', array_keys($field['options'])))],
                    'textarea' => ['string', 'max:1500'],
                    default => ['string', 'max:300'],
                },
            ];
        }

        if (isset($rules['values.to'], $rules['values.from'])) {
            $rules['values.to'][] = 'after_or_equal:values.from';
        }

        if (isset($rules['values.net'])) {
            $rules['values.net'][] = 'lte:values.gross';
        }

        $this->validate($rules, [
            'values.to.after_or_equal' => 'The to date cannot be before the from date.',
            'values.net.lte' => 'The net salary cannot be more than the gross salary.',
        ], $attributes);

        if ($template === OfficialDocumentTemplate::InternshipCertificate
            && (float) $this->values['observation'] + (float) $this->values['teaching'] <= 0) {
            $this->addError('values.observation', 'Enter the observation or practice-teaching hours completed.');

            return null;
        }

        return app(OfficialDocumentRenderer::class)->pdf(
            [...$documents->present($this->school(), auth()->user(), $this->person, $template, $this->cleanValues($documents, $template), $this->issueDetails()), ...$this->issuedMarks],
        );
    }

    /**
     * @return array<string, string>
     */
    private function cleanValues(OfficialDocuments $documents, OfficialDocumentTemplate $template): array
    {
        $clean = [];

        foreach ($documents->fields($template, $this->person) as $field) {
            $value = $this->values[$field['key']] ?? '';
            $clean[$field['key']] = is_scalar($value) ? trim((string) $value) : '';
        }

        return $clean;
    }

    /**
     * @return array{reference: string, issued_on: string, signatory_name: string, signatory_designation: string}
     */
    private function issueDetails(): array
    {
        return [
            'reference' => $this->reference,
            'issued_on' => $this->issuedOn,
            'signatory_name' => $this->signatoryName,
            'signatory_designation' => $this->signatoryDesignation,
        ];
    }

    private function authorizedTemplate(OfficialDocuments $documents): OfficialDocumentTemplate
    {
        $template = OfficialDocumentTemplate::tryFrom($this->template);
        abort_if($template === null || $template === OfficialDocumentTemplate::ExperienceCertificate, 404);
        abort_unless($documents->mayIssue(auth()->user(), $this->person, $template), 403);
        $this->documentRequest($template, $this->person);

        return $template;
    }

    private function school(): School
    {
        $school = current_school();
        abort_if($school === null, 403);

        return $school;
    }
}
