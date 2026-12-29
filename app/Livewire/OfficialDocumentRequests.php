<?php

namespace App\Livewire;

use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Enums\OfficialDocumentTemplate;
use App\Enums\PortalArea;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\StudentRecord;
use App\Services\Portal\PortalAccess;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Let staff ask for their own letters and families ask for a child's.
 *
 * Without an enrollment the signed-in member of staff asks for themselves.
 */
class OfficialDocumentRequests extends Component
{
    use DispatchesStatusNotifications;

    #[Locked]
    public ?StudentRecord $studentRecord = null;

    public string $template = '';

    public string $purpose = '';

    protected ManageOfficialDocumentRequest $requests;

    public function boot(ManageOfficialDocumentRequest $requests): void
    {
        $this->requests = $requests;
    }

    public function mount(): void
    {
        $this->ensureAccess();
        $this->template = $this->templates()[0]->value;
    }

    public function send(): void
    {
        $this->ensureAccess();
        $this->purpose = trim($this->purpose);

        $this->validate([
            'template' => ['required', Rule::in(array_map(fn (OfficialDocumentTemplate $template): string => $template->value, $this->templates()))],
            'purpose' => ['nullable', 'string', 'max:300'],
        ], [
            'template.in' => 'You cannot request this document.',
        ], [
            'template' => 'document',
        ]);

        $template = OfficialDocumentTemplate::from($this->template);

        try {
            if ($this->studentRecord === null) {
                $this->requests->requestAsStaff(auth()->user(), $template, $this->purpose);
            } else {
                $this->requests->requestForLearner(auth()->user(), $this->studentRecord, $template, $this->purpose);
            }
        } catch (InvalidValueException $exception) {
            $this->addError('template', $exception->getMessage());

            return;
        }

        $this->reset('purpose');
        $this->notify('Your request was sent to the school. The document will be emailed to you.');
    }

    public function withdraw(int $requestId): void
    {
        $this->ensureAccess();
        $request = $this->requests->madeBy(auth()->user(), $this->studentRecord)->findOrFail($requestId);

        try {
            $this->requests->cancel($request, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->notify('Request taken back.');
    }

    public function render(): View
    {
        $this->ensureAccess();
        $templates = $this->templates();

        return view('livewire.official-document-requests', [
            'templates' => $templates,
            'chosen' => OfficialDocumentTemplate::tryFrom($this->template),
            'refusal' => $this->studentRecord === null ? null : $this->requests->learnerRefusal($this->studentRecord),
            'requests' => $this->requests->madeBy(auth()->user(), $this->studentRecord)->latest('id')->get(),
        ]);
    }

    /**
     * @return array<int, OfficialDocumentTemplate>
     */
    private function templates(): array
    {
        return $this->studentRecord === null
            ? $this->requests->staffTemplates(auth()->user())
            : $this->requests->learnerTemplates($this->studentRecord);
    }

    private function ensureAccess(): void
    {
        if ($this->studentRecord === null) {
            abort_unless($this->requests->mayRequestAsStaff(auth()->user()), 403);

            return;
        }

        $access = app(PortalAccess::class);
        abort_unless($access->canRead(auth()->user(), $this->studentRecord), 403);
        abort_unless($access->areaIsOpen(PortalArea::Documents, $this->studentRecord->school_id), 404);
    }
}
