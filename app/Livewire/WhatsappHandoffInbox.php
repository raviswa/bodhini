<?php

namespace App\Livewire;

use App\Actions\Admissions\RecordWhatsappHandoffAsAdmissionEnquiry;
use App\Actions\Autom8\ReplyToWhatsappHandoff;
use App\Enums\WhatsappHandoffStatus;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\AdmissionEnquiry;
use App\Models\User;
use App\Models\WhatsappHandoffRequest;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Livewire\Component;

class WhatsappHandoffInbox extends Component
{
    use DispatchesStatusNotifications;

    /** @var array<int, string> */
    public array $replies = [];

    public function boot(): void
    {
        Gate::authorize('manage whatsapp handoffs');
    }

    public function reply(int $handoffId, ReplyToWhatsappHandoff $reply): void
    {
        $handoff = WhatsappHandoffRequest::query()->inSchool()->findOrFail($handoffId);

        $this->validate([
            'replies.'.$handoffId => ['required', 'string', 'max:1000'],
        ], [], [
            'replies.'.$handoffId => 'reply',
        ]);

        try {
            $reply->reply($handoff, $this->replies[$handoffId], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('handoff', $exception->getMessage());

            return;
        }

        unset($this->replies[$handoffId]);
        $this->notify('Reply sent on WhatsApp.');
    }

    public function recordAsAdmissionEnquiry(int $handoffId, RecordWhatsappHandoffAsAdmissionEnquiry $record): void
    {
        Gate::authorize('create', AdmissionEnquiry::class);

        $handoff = WhatsappHandoffRequest::query()->inSchool()->findOrFail($handoffId);
        $actor = auth()->user();

        if (!$actor instanceof User) {
            abort(403);
        }

        try {
            $record->record($handoff, $actor);
        } catch (InvalidValueException $exception) {
            $this->addError('handoff', $exception->getMessage());

            return;
        }

        $this->notify('Admission enquiry recorded.');
    }

    public function render(): ViewContract
    {
        return View::make('livewire.whatsapp-handoff-inbox', [
            'open' => WhatsappHandoffRequest::query()
                ->inSchool()
                ->where('status', WhatsappHandoffStatus::Open)
                ->with('studentRecord.user:id,name')
                ->oldest()
                ->limit(100)
                ->get(),
            'answered' => WhatsappHandoffRequest::query()
                ->inSchool()
                ->where('status', WhatsappHandoffStatus::Closed)
                ->with('answeredBy:id,name')
                ->latest('answered_at')
                ->limit(20)
                ->get(),
        ]);
    }
}
