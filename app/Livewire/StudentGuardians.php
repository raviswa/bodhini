<?php

namespace App\Livewire;

use App\Actions\Identity\UpdateGuardianLink;
use App\Enums\GuardianConsentKind;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\ParentRecord;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StudentGuardians extends Component
{
    use DispatchesStatusNotifications;

    public User $student;

    #[Locked]
    public bool $canManage = false;

    /** @var array<int, array{parent_record_id: int, user_id: int, name: string, phone: string|null, email: string|null, relationship: string|null, is_fee_payer: bool, photo_consent: bool, health_consent: bool}> */
    #[Locked]
    public array $guardians = [];

    public function mount(User $student): void
    {
        Gate::authorize('view', [$student, 'student']);

        $this->student = $student;
        $this->canManage = Gate::allows('update', [$student, 'student']) && auth()->user()->can('update parent');
        $this->loadGuardians();
    }

    public function setFeePayer(int $parentRecordId, UpdateGuardianLink $updateGuardianLink): void
    {
        $this->authorizeManage();

        $guardian = $this->guardianUserFor($parentRecordId);

        try {
            $updateGuardianLink->update($guardian, $this->student, ['is_fee_payer' => true], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->loadGuardians();
        $this->notify('Fee payer updated.');
    }

    public function saveRelationship(int $parentRecordId, string $relationship, UpdateGuardianLink $updateGuardianLink): void
    {
        $this->authorizeManage();

        $guardian = $this->guardianUserFor($parentRecordId);

        try {
            $updateGuardianLink->update($guardian, $this->student, ['relationship' => $relationship], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->loadGuardians();
        $this->notify('Relationship saved.');
    }

    public function toggleConsent(int $parentRecordId, string $kind, UpdateGuardianLink $updateGuardianLink): void
    {
        $this->authorizeManage();

        $consentKind = GuardianConsentKind::from($kind);
        $guardian = $this->guardianUserFor($parentRecordId);
        $current = collect($this->guardians)->firstWhere('parent_record_id', $parentRecordId);
        $granted = match ($consentKind) {
            GuardianConsentKind::PhotoOnId => !($current['photo_consent'] ?? false),
            GuardianConsentKind::HealthShare => !($current['health_consent'] ?? false),
        };

        try {
            $updateGuardianLink->recordConsent($guardian, $this->student, $consentKind, auth()->user(), $granted);
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->loadGuardians();
        $this->notify($granted ? 'Consent recorded.' : 'Consent withdrawn.');
    }

    public function render()
    {
        return view('livewire.student-guardians');
    }

    private function authorizeManage(): void
    {
        abort_unless($this->canManage, 403);
    }

    private function guardianUserFor(int $parentRecordId): User
    {
        $record = ParentRecord::query()->with('user')->findOrFail($parentRecordId);

        abort_if($record->user === null, 404);

        return $record->user;
    }

    private function loadGuardians(): void
    {
        $linked = $this->student->parents()
            ->with('user:id,name,email,phone')
            ->get();

        $this->guardians = $linked->map(fn (ParentRecord $parentRecord): array => [
            'parent_record_id' => $parentRecord->id,
            'user_id' => $parentRecord->user_id,
            'name' => $parentRecord->user?->name ?? '—',
            'phone' => $parentRecord->user?->phone,
            'email' => $parentRecord->user?->email,
            'relationship' => $parentRecord->pivot->relationship,
            'is_fee_payer' => (bool) $parentRecord->pivot->is_fee_payer,
            'photo_consent' => $parentRecord->pivot->consent_photo_on_id_at !== null,
            'health_consent' => $parentRecord->pivot->consent_health_share_at !== null,
        ])->values()->all();
    }
}
