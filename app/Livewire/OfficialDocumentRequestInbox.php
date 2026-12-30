<?php

namespace App\Livewire;

use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Actions\Documents\ManageOfficialDocumentSignatures;
use App\Enums\OfficialDocumentRequestStatus;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * List the certificates and letters staff and families asked for.
 */
class OfficialDocumentRequestInbox extends Component
{
    use WithPagination;

    #[Url(except: 'pending')]
    public string $status = 'pending';

    protected ManageOfficialDocumentRequest $requests;

    public function boot(ManageOfficialDocumentRequest $requests): void
    {
        abort_unless($requests->mayHandleAny(auth()->user()), 403);
        $this->requests = $requests;
    }

    public function mount(): void
    {
        if ($this->status !== 'all' && OfficialDocumentRequestStatus::tryFrom($this->status) === null) {
            $this->status = OfficialDocumentRequestStatus::Pending->value;
        }
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $actor = auth()->user();
        $status = OfficialDocumentRequestStatus::tryFrom($this->status);

        return view('livewire.official-document-request-inbox', [
            'requests' => $this->requests->inbox($actor)
                ->when($status !== null, fn ($query) => $query->where('status', $status))
                ->with(['subject', 'requestedBy'])
                ->latest('id')
                ->paginate(15),
            'statuses' => OfficialDocumentRequestStatus::cases(),
            'waitingCount' => $this->requests->inbox($actor)->pending()->count(),
            'mayManageSignatures' => app(ManageOfficialDocumentSignatures::class)->mayManage($actor),
        ]);
    }
}
