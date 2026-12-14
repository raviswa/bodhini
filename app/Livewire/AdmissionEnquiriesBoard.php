<?php

namespace App\Livewire;

use App\Actions\Admissions\AdvanceAdmissionEnquiry;
use App\Actions\Admissions\RecordAdmissionEnquiry;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\AdmissionEnquiry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class AdmissionEnquiriesBoard extends Component
{
    use DispatchesStatusNotifications;

    public string $contact_name = '';

    public string $contact_phone = '';

    public string $child_name = '';

    public string $source = '';

    public string $notes = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', AdmissionEnquiry::class);
        $this->source = AdmissionEnquirySource::WalkIn->value;
    }

    public function render(): View
    {
        $enquiries = AdmissionEnquiry::query()
            ->inSchool()
            ->with(['program:id,name', 'assignee:id,name'])
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return view('livewire.admission-enquiries-board', [
            'enquiries' => $enquiries,
            'sources' => AdmissionEnquirySource::cases(),
            'statuses' => AdmissionEnquiryStatus::cases(),
        ]);
    }

    public function createEnquiry(RecordAdmissionEnquiry $record): void
    {
        Gate::authorize('create', AdmissionEnquiry::class);

        $validated = $this->validate([
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:20'],
            'child_name' => ['nullable', 'string', 'max:120'],
            'source' => ['required', Rule::enum(AdmissionEnquirySource::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $school = current_school();

        if ($school === null) {
            $this->addError('contact_name', 'Choose a campus first.');

            return;
        }

        $record->create($school, [
            'contact_name' => $validated['contact_name'],
            'contact_phone' => $validated['contact_phone'],
            'child_name' => $validated['child_name'] ?: null,
            'source' => AdmissionEnquirySource::from($validated['source']),
            'notes' => $validated['notes'] ?: null,
        ], auth()->user());

        $this->reset(['contact_name', 'contact_phone', 'child_name', 'notes']);
        $this->notify('Enquiry recorded.');
    }

    public function advanceStatus(int $enquiryId, string $status, AdvanceAdmissionEnquiry $advance): void
    {
        $enquiry = AdmissionEnquiry::inSchool()->findOrFail($enquiryId);
        Gate::authorize('update', $enquiry);

        $advance->advance(
            $enquiry,
            AdmissionEnquiryStatus::from($status),
            [],
            auth()->user(),
        );

        $this->notify('Enquiry updated.');
    }
}
