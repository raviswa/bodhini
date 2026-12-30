<?php

namespace App\Livewire\Concerns;

use App\Actions\Documents\ManageOfficialDocumentSignatures;
use App\Models\OfficialDocumentSeal;
use App\Models\OfficialDocumentSignatory;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Put a stored signature and the office seal on a certificate or letter.
 *
 * @mixin Component
 */
trait AppliesOfficialSignature
{
    public bool $applySignature = false;

    public string $signatoryId = '';

    /**
     * The marks on the document being issued.
     *
     * @var array<string, string>
     */
    protected array $issuedMarks = [];

    /**
     * @var array<string, string|bool>
     */
    protected array $issuedMarksAudit = [];

    protected function fillSignature(): void
    {
        $signatures = app(ManageOfficialDocumentSignatures::class);
        $actor = auth()->user();

        if (!$signatures->mayManage($actor)) {
            return;
        }

        $signatories = $signatures->signatories(withImages: false);
        $own = $signatories->first(fn (OfficialDocumentSignatory $signatory): bool => mb_strtolower($signatory->name) === mb_strtolower(trim((string) $actor->name)));
        $chosen = $own ?? $signatories->first();

        $this->signatoryId = (string) $chosen?->id;
        $this->applySignature = $chosen !== null || $signatures->hasSeal();
    }

    /**
     * Settle the marks of the document about to be issued, before it is validated.
     *
     * @throws ValidationException
     */
    protected function prepareSignature(): void
    {
        $this->issuedMarks = [];
        $this->issuedMarksAudit = [];

        if (!$this->applySignature) {
            return;
        }

        $signatures = app(ManageOfficialDocumentSignatures::class);
        abort_unless($signatures->mayManage(auth()->user()), 403);

        [$signatory, $seal] = $this->chosenMarks($signatures);

        if ($signatory === null) {
            if ($signatures->signatories(withImages: false)->isNotEmpty()) {
                throw ValidationException::withMessages(['signatoryId' => 'Choose a signatory.']);
            }

            if ($this->signatoryId !== '' || $seal === null) {
                $this->signatoryId = '';
                $this->applySignature = $seal !== null;

                throw ValidationException::withMessages(['applySignature' => 'The signature or seal you chose was removed. Check the details and try again.']);
            }
        }

        $this->issuedMarks = $signatures->marks($signatory, $seal);
        $this->issuedMarksAudit = $signatures->auditContext($signatory, $seal);
    }

    /**
     * The free-text signatory fields are ignored once a stored signature is chosen.
     *
     * @return array<int, string>
     */
    protected function signatoryTextRules(): array
    {
        return isset($this->issuedMarks['signatureImage']) ? ['nullable'] : ['required', 'string', 'max:100'];
    }

    /**
     * What the form and its preview need.
     *
     * @return array{signing: array{allowed: bool, signatories: array<int, string>, hasSeal: bool}, marks: array<string, string>}
     */
    protected function signaturePreview(): array
    {
        $signatures = app(ManageOfficialDocumentSignatures::class);
        if (!$signatures->mayManage(auth()->user())) {
            return ['signing' => ['allowed' => false, 'signatories' => [], 'hasSeal' => false], 'marks' => []];
        }

        $options = [];

        foreach ($signatures->signatories(withImages: false) as $signatory) {
            $options[$signatory->id] = $signatory->name.' · '.$signatory->designation;
        }

        $marks = [];

        if ($this->applySignature) {
            [$signatory, $seal] = $this->chosenMarks($signatures);
            $marks = $signatures->marks($signatory, $seal);
        }

        return [
            'signing' => ['allowed' => true, 'signatories' => $options, 'hasSeal' => $signatures->hasSeal()],
            'marks' => $marks,
        ];
    }

    /**
     * @return array{0: OfficialDocumentSignatory|null, 1: OfficialDocumentSeal|null}
     */
    private function chosenMarks(ManageOfficialDocumentSignatures $signatures): array
    {
        return [
            ctype_digit($this->signatoryId) ? $signatures->findSignatory((int) $this->signatoryId) : null,
            $signatures->seal(),
        ];
    }
}
