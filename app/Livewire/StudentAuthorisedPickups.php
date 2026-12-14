<?php

namespace App\Livewire;

use App\Actions\IdCard\IssueIdCredential;
use App\Actions\Identity\DeleteAuthorisedPickup;
use App\Actions\Identity\SaveAuthorisedPickup;
use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\AuthorisedPickup;
use App\Models\IdCredential;
use App\Models\StudentRecord;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StudentAuthorisedPickups extends Component
{
    use DispatchesStatusNotifications;

    public User $student;

    public ?StudentRecord $studentRecord = null;

    #[Locked]
    public bool $canManage = false;

    #[Locked]
    public bool $canIssuePickupCard = false;

    /** @var array<int, array{id: int, name: string, phone: string|null, relationship: string|null, notes: string|null, has_active_card: bool}> */
    #[Locked]
    public array $pickups = [];

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $phone = '';

    public string $relationship = '';

    public string $notes = '';

    public function mount(User $student): void
    {
        Gate::authorize('view', [$student, 'student']);

        $this->student = $student;
        $this->studentRecord = $student->studentRecord;
        $this->canManage = Gate::allows('create', AuthorisedPickup::class);
        $this->canIssuePickupCard = auth()->user()->can('issue id cards');
        $this->loadPickups();
    }

    public function issuePickupCard(int $pickupId, IssueIdCredential $issueIdCredential): void
    {
        abort_unless($this->canIssuePickupCard, 403);

        $pickup = AuthorisedPickup::query()->findOrFail($pickupId);
        Gate::authorize('update', $pickup);

        try {
            $issueIdCredential->issue(
                IdCredentialSubjectType::AuthorisedPickup,
                $pickup->id,
                current_school(),
                auth()->user(),
            );
        } catch (\InvalidArgumentException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->loadPickups();
        $this->notify('Pickup QR card issued.');
    }

    public function openCreate(): void
    {
        abort_unless($this->canManage, 403);

        $this->resetForm();
        $this->showForm = true;
        $this->editingId = null;
    }

    public function openEdit(int $pickupId): void
    {
        abort_unless($this->canManage, 403);

        $pickup = collect($this->pickups)->firstWhere('id', $pickupId);

        if ($pickup === null) {
            return;
        }

        $this->name = $pickup['name'];
        $this->phone = $pickup['phone'] ?? '';
        $this->relationship = $pickup['relationship'] ?? '';
        $this->notes = $pickup['notes'] ?? '';
        $this->editingId = $pickupId;
        $this->showForm = true;
    }

    public function save(SaveAuthorisedPickup $saveAuthorisedPickup): void
    {
        abort_unless($this->canManage, 403);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($this->studentRecord === null) {
            $this->notify('This learner is not enrolled at this campus.', 'danger');

            return;
        }

        $attributes = [
            'name' => $this->name,
            'phone' => $this->phone,
            'relationship' => $this->relationship,
            'notes' => $this->notes,
        ];

        try {
            if ($this->editingId !== null) {
                $pickup = AuthorisedPickup::query()->findOrFail($this->editingId);
                Gate::authorize('update', $pickup);
                $saveAuthorisedPickup->update($pickup, $attributes, auth()->user());
            } else {
                $saveAuthorisedPickup->create($this->studentRecord, $attributes, auth()->user());
            }
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->showForm = false;
        $this->resetForm();
        $this->loadPickups();
        $this->notify('Authorised pickup saved.');
    }

    public function delete(int $pickupId, DeleteAuthorisedPickup $deleteAuthorisedPickup): void
    {
        abort_unless($this->canManage, 403);

        $pickup = AuthorisedPickup::query()->findOrFail($pickupId);
        Gate::authorize('delete', $pickup);

        try {
            $deleteAuthorisedPickup->delete($pickup, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->loadPickups();
        $this->notify('Authorised pickup removed.');
    }

    public function render()
    {
        return view('livewire.student-authorised-pickups');
    }

    private function loadPickups(): void
    {
        if ($this->studentRecord === null) {
            $this->pickups = [];

            return;
        }

        $activeCards = IdCredential::query()
            ->inSchool()
            ->where('subject_type', IdCredentialSubjectType::AuthorisedPickup)
            ->where('status', IdCredentialStatus::Active)
            ->pluck('subject_id')
            ->all();

        $this->pickups = $this->studentRecord->authorisedPickups()
            ->get()
            ->map(fn (AuthorisedPickup $pickup): array => [
                'id' => $pickup->id,
                'name' => $pickup->name,
                'phone' => $pickup->phone,
                'relationship' => $pickup->relationship,
                'notes' => $pickup->notes,
                'has_active_card' => in_array($pickup->id, $activeCards, true),
            ])
            ->all();
    }

    private function resetForm(): void
    {
        $this->name = '';
        $this->phone = '';
        $this->relationship = '';
        $this->notes = '';
    }
}
