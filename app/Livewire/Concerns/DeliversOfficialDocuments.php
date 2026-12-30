<?php

namespace App\Livewire\Concerns;

use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Enums\OfficialDocumentTemplate;
use App\Exceptions\InvalidValueException;
use App\Models\OfficialDocumentRequest;
use App\Models\School;
use App\Models\User;
use App\Services\Documents\OfficialDocumentRenderer;
use App\Services\Documents\OfficialDocuments;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download a certificate or letter, or email it to its recipient.
 *
 * When the document answers a request, emailing it closes that request.
 *
 * @mixin Component
 */
trait DeliversOfficialDocuments
{
    #[Locked]
    public ?int $documentRequestId = null;

    public string $recipientEmail = '';

    public string $recipientName = '';

    public string $emailSubject = '';

    public string $emailMessage = '';

    protected function documentRequest(OfficialDocumentTemplate $template, User $person): ?OfficialDocumentRequest
    {
        if ($this->documentRequestId === null) {
            return null;
        }

        $request = OfficialDocumentRequest::query()->inSchool()->findOrFail($this->documentRequestId);
        abort_unless($request->template === $template
            && $request->subject_user_id === $person->id
            && app(ManageOfficialDocumentRequest::class)->mayIssue($request, auth()->user()), 403);

        return $request;
    }

    protected function fillDelivery(School $school, OfficialDocumentTemplate $template, User $person): void
    {
        $renderer = app(OfficialDocumentRenderer::class);
        $recipient = $this->deliveryRecipients($template, $person)[0] ?? null;

        $this->recipientEmail = $recipient['email'] ?? '';
        $this->recipientName = $recipient['name'] ?? '';
        $this->emailSubject = $renderer->emailSubject($school, $template, $person);
        $this->emailMessage = $renderer->emailMessage($school, $template, $person);
    }

    protected function pickRecipient(OfficialDocumentTemplate $template, User $person, int $index): void
    {
        $recipient = $this->deliveryRecipients($template, $person)[$index] ?? null;

        if ($recipient !== null) {
            $this->recipientEmail = $recipient['email'];
            $this->recipientName = $recipient['name'];
        }
    }

    protected function validateDelivery(OfficialDocumentTemplate $template, User $person): void
    {
        $request = $this->documentRequest($template, $person);

        if ($request !== null && !$request->isPending()) {
            throw ValidationException::withMessages(['recipientEmail' => 'This request is already closed.']);
        }

        $this->recipientEmail = trim($this->recipientEmail);
        $this->recipientName = trim($this->recipientName);
        $this->emailSubject = trim($this->emailSubject);
        $this->emailMessage = trim($this->emailMessage);

        $known = array_column($this->deliveryRecipients($template, $person), 'email');

        $this->validate([
            'recipientEmail' => ['required', in_array($this->recipientEmail, $known, true) ? 'email:rfc' : new_email_rule(), 'max:255'],
            'recipientName' => ['nullable', 'string', 'max:100'],
            'emailSubject' => ['required', 'string', 'max:200'],
            'emailMessage' => ['required', 'string', 'max:3000'],
        ], [], [
            'recipientEmail' => 'recipient email',
            'recipientName' => 'recipient name',
            'emailSubject' => 'email subject',
            'emailMessage' => 'email message',
        ]);
    }

    /**
     * @param  array<string, string|bool>  $marks
     */
    protected function sendDocument(School $school, OfficialDocumentTemplate $template, User $person, string $reference, string $pdf, array $marks = []): void
    {
        $deliver = fn () => app(OfficialDocumentRenderer::class)->email(
            $school,
            $template,
            $person,
            $reference,
            $this->recipientEmail,
            $this->recipientName,
            $this->emailSubject,
            $this->emailMessage,
            $pdf,
            $marks,
        );
        $message = $template->label().' was emailed to '.$this->recipientEmail.'.';
        $request = $this->documentRequest($template, $person);

        if ($request === null) {
            $deliver();
            $this->notify($message);

            return;
        }

        try {
            app(ManageOfficialDocumentRequest::class)->fulfil($request, auth()->user(), $reference, $this->recipientEmail, $deliver);
        } catch (InvalidValueException $exception) {
            $this->addError('recipientEmail', $exception->getMessage());

            return;
        }

        $this->notify($message);
        $this->redirectRoute('document-requests.show', $request);
    }

    /**
     * @param  array<string, string|bool>  $marks
     */
    protected function downloadDocument(OfficialDocumentTemplate $template, User $person, string $reference, string $pdf, array $marks = []): StreamedResponse
    {
        $renderer = app(OfficialDocumentRenderer::class);
        $renderer->recordDownload($template, $person, $reference, $marks);

        return response()->streamDownload(static function () use ($pdf): void {
            echo $pdf;
        }, $renderer->fileName($template, $person), ['Content-Type' => 'application/pdf']);
    }

    /**
     * The usual recipients, with whoever asked for the document first.
     *
     * @return array<int, array{name: string, email: string}>
     */
    protected function deliveryRecipients(OfficialDocumentTemplate $template, User $person): array
    {
        $documents = app(OfficialDocuments::class);
        $recipients = $documents->recipients($person, $template);
        $requester = $this->documentRequest($template, $person)?->requestedBy()->first();

        if ($requester === null || $requester->trashed() || !$documents->usableEmail($requester->email)) {
            return $recipients;
        }

        $others = array_filter($recipients, fn (array $recipient): bool => $recipient['email'] !== $requester->email);

        return [['name' => (string) $requester->name, 'email' => (string) $requester->email], ...array_values($others)];
    }
}
