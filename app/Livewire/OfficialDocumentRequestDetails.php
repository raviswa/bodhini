<?php

namespace App\Livewire;

use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\OfficialDocumentRequest;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Show one document request and let the school decline it.
 */
class OfficialDocumentRequestDetails extends Component
{
    use DispatchesStatusNotifications;

    #[Locked]
    public OfficialDocumentRequest $documentRequest;

    public string $reason = '';

    protected ManageOfficialDocumentRequest $requests;

    public function boot(ManageOfficialDocumentRequest $requests): void
    {
        $this->requests = $requests;
    }

    public function decline(): void
    {
        $this->ensureAccess();
        $this->reason = trim($this->reason);

        $this->validate(
            ['reason' => ['required', 'string', 'max:2000']],
            ['reason.required' => 'Say why the request is declined.'],
        );

        try {
            $this->documentRequest = $this->requests->decline($this->documentRequest, auth()->user(), $this->reason);
        } catch (InvalidValueException $exception) {
            $this->addError('reason', $exception->getMessage());

            return;
        }

        $this->notify('The request was declined and the requester was told why.');
        $this->redirectRoute('document-requests.show', $this->documentRequest);
    }

    public function render(): View
    {
        $this->ensureAccess();
        $this->documentRequest->loadMissing(['subject', 'requestedBy', 'handledBy']);

        return view('livewire.official-document-request-details', [
            'mayIssue' => $this->requests->mayIssue($this->documentRequest, auth()->user()),
        ]);
    }

    private function ensureAccess(): void
    {
        abort_unless($this->requests->mayDecline($this->documentRequest, auth()->user()), 403);
    }
}
