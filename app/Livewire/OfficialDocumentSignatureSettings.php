<?php

namespace App\Livewire;

use App\Actions\Documents\ManageOfficialDocumentSignatures;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\OfficialDocumentSignatory;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Set up the signatures and the seal of the working school.
 */
class OfficialDocumentSignatureSettings extends Component
{
    use DispatchesStatusNotifications;
    use WithFileUploads;

    /** @var UploadedFile|null */
    public $sealUpload = null;

    /** @var UploadedFile|null */
    public $signatureUpload = null;

    #[Locked]
    public ?int $editingId = null;

    /**
     * Counts up to give the seal input a new key, which empties it.
     */
    #[Locked]
    public int $sealInput = 0;

    /**
     * Counts up to give the signature input a new key, which empties it.
     */
    #[Locked]
    public int $signatureInput = 0;

    public string $name = '';

    public string $designation = '';

    protected ManageOfficialDocumentSignatures $signatures;

    public function boot(ManageOfficialDocumentSignatures $signatures): void
    {
        abort_unless($signatures->mayManage(auth()->user()), 403);
        $this->signatures = $signatures;
    }

    public function saveSeal(): void
    {
        $this->validate(['sealUpload' => ['required', ...$this->imageRules()]], [], ['sealUpload' => 'seal image']);

        try {
            $this->signatures->saveSeal($this->sealUpload, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('sealUpload', $exception->getMessage());

            return;
        }

        $this->sealUpload = null;
        $this->sealInput++;
        $this->notify('The office seal was saved.');
    }

    public function removeSeal(): void
    {
        $this->signatures->removeSeal(auth()->user());
        $this->notify('The office seal was removed.');
    }

    public function editSignatory(int $id): void
    {
        $signatory = $this->signatory($id);

        $this->resetErrorBag();
        $this->editingId = $signatory->id;
        $this->name = $signatory->name;
        $this->designation = $signatory->designation;
        $this->clearSignatureUpload();
    }

    public function cancelEditing(): void
    {
        $this->resetErrorBag();
        $this->clearSignatoryForm();
    }

    public function saveSignatory(): void
    {
        $signatory = $this->editingId === null ? null : $this->signatory($this->editingId);
        $this->name = trim($this->name);
        $this->designation = trim($this->designation);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'designation' => ['required', 'string', 'max:100'],
            'signatureUpload' => [$signatory === null ? 'required' : 'nullable', ...$this->imageRules()],
        ], [], ['signatureUpload' => 'signature image']);

        try {
            $this->signatures->saveSignatory($signatory, $this->name, $this->designation, $this->signatureUpload, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('signatureUpload', $exception->getMessage());

            return;
        }

        $this->clearSignatoryForm();
        $this->notify($signatory === null ? 'The signatory was added.' : 'The signatory was saved.');
    }

    public function removeSignatory(int $id): void
    {
        $this->signatures->removeSignatory($this->signatory($id), auth()->user());

        if ($this->editingId === $id) {
            $this->clearSignatoryForm();
        }

        $this->notify('The signatory was removed.');
    }

    public function render(): View
    {
        return view('livewire.official-document-signature-settings', [
            'seal' => $this->signatures->seal(),
            'signatories' => $this->signatures->signatories(),
        ]);
    }

    private function signatory(int $id): OfficialDocumentSignatory
    {
        $signatory = $this->signatures->findSignatory($id);
        abort_if($signatory === null, 404);

        return $signatory;
    }

    private function clearSignatoryForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->designation = '';
        $this->clearSignatureUpload();
    }

    private function clearSignatureUpload(): void
    {
        $this->signatureUpload = null;
        $this->signatureInput++;
    }

    /**
     * @return array<int, string>
     */
    private function imageRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png', 'max:'.ManageOfficialDocumentSignatures::MAX_UPLOAD];
    }
}
