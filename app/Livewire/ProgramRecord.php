<?php

namespace App\Livewire;

use App\Actions\Cohort\AssignProgramBatchInstructor;
use App\Actions\Cohort\ChangeProgramParticipation;
use App\Actions\Cohort\ManageProgramBatchWaitlist;
use App\Actions\Cohort\SaveProgram;
use App\Actions\Cohort\SaveProgramBatch;
use App\Actions\Cohort\SaveProgramSession;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramBatchInstructorRole;
use App\Enums\ProgramBatchWaitlistStatus;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\Facility;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\ProgramBatchInstructor;
use App\Models\ProgramBatchWaitlistEntry;
use App\Models\ProgramSession;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\ListsSchoolPeople;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One programme: batches, places, waitlist, sessions, and instructors.
 */
class ProgramRecord extends Component
{
    use DispatchesStatusNotifications;
    use ListsSchoolPeople;

    #[Locked]
    public Program $program;

    public bool $isEditing = false;

    public string $name = '';

    public string $description = '';

    public bool $isActive = true;

    public string $selectedBatchId = '';

    public string $batchName = '';

    public string $batchCapacity = '';

    public bool $batchIsActive = true;

    public string $studentRecordId = '';

    public string $startsOn = '';

    public string $schedule = '';

    public string $staffId = '';

    public string $sessionWeekday = '';

    public string $sessionStartsAt = '09:00';

    public string $sessionEndsAt = '12:00';

    public string $sessionFacilityId = '';

    public string $instructorId = '';

    public string $instructorRole = 'lead';

    public function mount(Program $program): void
    {
        Gate::authorize('view', $program);

        $this->program = $program;
        $this->startsOn = school_today()->toDateString();
        $this->selectedBatchId = (string) ($program->batches()->orderBy('id')->value('id') ?? '');
    }

    public function updatedSelectedBatchId(): void
    {
        $this->resetValidation();
    }

    public function startEditing(): void
    {
        Gate::authorize('update', $this->program);

        $program = $this->program->fresh() ?? $this->program;
        $this->isEditing = true;
        $this->name = $program->name;
        $this->description = (string) $program->description;
        $this->isActive = $program->is_active;
    }

    public function stopEditing(): void
    {
        $this->isEditing = false;
        $this->resetValidation();
    }

    public function save(SaveProgram $saveProgram): void
    {
        Gate::authorize('update', $this->program);

        $this->name = trim($this->name);
        $this->description = trim($this->description);

        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'isActive' => ['boolean'],
        ]);

        try {
            $this->program = $saveProgram->update($this->program, [
                'name' => $this->name,
                'description' => $this->description === '' ? null : $this->description,
                'is_active' => $this->isActive,
            ], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('name', $exception->getMessage());

            return;
        }

        $this->isEditing = false;
        $this->notify('The programme was saved.');
    }

    public function saveBatch(SaveProgramBatch $saveBatch): void
    {
        Gate::authorize('update', $this->program);

        $this->batchName = trim($this->batchName);

        $this->validate([
            'batchName' => ['required', 'string', 'max:100'],
            'batchCapacity' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'batchIsActive' => ['boolean'],
        ], [], ['batchName' => 'batch name', 'batchCapacity' => 'capacity']);

        try {
            $batch = $saveBatch->create($this->program, [
                'name' => $this->batchName,
                'capacity' => $this->batchCapacity === '' ? null : (int) $this->batchCapacity,
                'is_active' => $this->batchIsActive,
            ], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('batchName', $exception->getMessage());

            return;
        }

        $this->selectedBatchId = (string) $batch->id;
        $this->reset('batchName', 'batchCapacity');
        $this->batchIsActive = true;
        $this->notify('The batch was added.');
    }

    public function givePlace(ChangeProgramParticipation $changeParticipation): void
    {
        Gate::authorize('update', $this->program);

        $this->schedule = trim($this->schedule);
        $batch = $this->selectedBatch();

        if ($batch === null) {
            $this->addError('selectedBatchId', 'Choose a batch.');

            return;
        }

        $this->validate([
            'selectedBatchId' => ['required', 'integer'],
            'studentRecordId' => ['required', 'integer', Rule::exists((new StudentRecord)->getTable(), 'id')->where('school_id', current_school_id())],
            'startsOn' => ['required', 'date'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'staffId' => ['nullable', 'integer', Rule::in($this->schoolWorkers()->pluck('id')->all())],
        ], [
            'studentRecordId.exists' => 'Choose a learner of this school.',
            'staffId.in' => 'Choose somebody who works in this school.',
        ], ['studentRecordId' => 'learner', 'startsOn' => 'start date', 'staffId' => 'person running it', 'selectedBatchId' => 'batch']);

        $enrollment = StudentRecord::query()->inSchool()->with('user:id,name')->findOrFail((int) $this->studentRecordId);

        try {
            $place = $changeParticipation->join(
                program: $this->program,
                enrollment: $enrollment,
                startsOn: $this->startsOn,
                staff: $this->staffId === '' ? null : User::query()->findOrFail((int) $this->staffId),
                schedule: $this->schedule === '' ? null : $this->schedule,
                actor: auth()->user(),
                batch: $batch,
            );
        } catch (InvalidValueException $exception) {
            $this->addError('studentRecordId', $exception->getMessage());

            return;
        }

        if (!$place->wasRecentlyCreated) {
            $this->addError('studentRecordId', "{$enrollment->user?->name} already has a place in this programme.");

            return;
        }

        $this->reset('studentRecordId', 'schedule', 'staffId');
        $this->notify("{$enrollment->user?->name} has a place.");
    }

    public function movePlace(int $participationId, string $status, string $seen, ChangeProgramParticipation $changeParticipation): void
    {
        Gate::authorize('update', $this->program);

        $place = $this->program->participations()->findOrFail($participationId);
        $status = ParticipationStatus::tryFrom($status);
        $seen = ParticipationStatus::tryFrom($seen);

        if ($status === null || $seen === null) {
            $this->notify('Choose a state from the list.', 'danger');

            return;
        }

        try {
            $place = $changeParticipation->changeStatus($place, $status, seen: $seen, actor: auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        $this->notify('The place is now '.$place->status->label().'.');
    }

    public function enqueueWaitlist(ManageProgramBatchWaitlist $waitlist): void
    {
        Gate::authorize('update', $this->program);

        $batch = $this->selectedBatch();

        if ($batch === null) {
            $this->addError('selectedBatchId', 'Choose a batch.');

            return;
        }

        $this->validate([
            'studentRecordId' => ['required', 'integer', Rule::exists((new StudentRecord)->getTable(), 'id')->where('school_id', current_school_id())],
        ], ['studentRecordId.exists' => 'Choose a learner of this school.'], ['studentRecordId' => 'learner']);

        $enrollment = StudentRecord::query()->inSchool()->with('user:id,name')->findOrFail((int) $this->studentRecordId);

        try {
            $waitlist->enqueue($batch, $enrollment, actor: auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('studentRecordId', $exception->getMessage());

            return;
        }

        $this->reset('studentRecordId');
        $this->notify("{$enrollment->user?->name} was added to the waitlist.");
    }

    public function promoteWaitlist(ManageProgramBatchWaitlist $waitlist): void
    {
        Gate::authorize('update', $this->program);

        $batch = $this->selectedBatch();

        if ($batch === null) {
            $this->notify('Choose a batch.', 'danger');

            return;
        }

        try {
            $place = $waitlist->promoteNext($batch, auth()->user());
        } catch (InvalidValueException $exception) {
            $this->notify($exception->getMessage(), 'danger');

            return;
        }

        if ($place === null) {
            $this->notify('Nobody is waiting for this batch.');

            return;
        }

        $this->notify('The next learner on the waitlist was given a place.');
    }

    public function withdrawWaitlist(int $entryId, ManageProgramBatchWaitlist $waitlist): void
    {
        Gate::authorize('update', $this->program);

        $entry = ProgramBatchWaitlistEntry::query()
            ->where('program_batch_id', $this->selectedBatchId)
            ->findOrFail($entryId);

        $waitlist->withdraw($entry, auth()->user());
        $this->notify('The waitlist entry was withdrawn.');
    }

    public function addSession(SaveProgramSession $sessions): void
    {
        Gate::authorize('update', $this->program);

        $batch = $this->selectedBatch();

        if ($batch === null) {
            $this->addError('selectedBatchId', 'Choose a batch.');

            return;
        }

        $this->validate([
            'sessionWeekday' => ['nullable', 'integer', 'between:0,6'],
            'sessionStartsAt' => ['required', 'date_format:H:i'],
            'sessionEndsAt' => ['required', 'date_format:H:i'],
            'sessionFacilityId' => ['nullable', 'integer', Rule::exists((new Facility)->getTable(), 'id')->where('school_id', current_school_id())],
        ], [], [
            'sessionWeekday' => 'weekday',
            'sessionStartsAt' => 'start time',
            'sessionEndsAt' => 'end time',
            'sessionFacilityId' => 'room',
        ]);

        try {
            $sessions->create($batch, [
                'weekday' => $this->sessionWeekday === '' ? null : (int) $this->sessionWeekday,
                'starts_at' => $this->sessionStartsAt.':00',
                'ends_at' => $this->sessionEndsAt.':00',
                'facility_id' => $this->sessionFacilityId === '' ? null : (int) $this->sessionFacilityId,
            ], auth()->user());
        } catch (InvalidValueException $exception) {
            $this->addError('sessionFacilityId', $exception->getMessage());

            return;
        }

        $this->notify('The session was added.');
    }

    public function removeSession(int $sessionId, SaveProgramSession $sessions): void
    {
        Gate::authorize('update', $this->program);

        $session = ProgramSession::query()
            ->where('program_id', $this->program->id)
            ->findOrFail($sessionId);

        $sessions->delete($session, auth()->user());
        $this->notify('The session was removed.');
    }

    public function assignInstructor(AssignProgramBatchInstructor $assign): void
    {
        Gate::authorize('update', $this->program);

        $batch = $this->selectedBatch();

        if ($batch === null) {
            $this->addError('selectedBatchId', 'Choose a batch.');

            return;
        }

        $this->validate([
            'instructorId' => ['required', 'integer', Rule::in($this->schoolWorkers()->pluck('id')->all())],
            'instructorRole' => ['required', Rule::enum(ProgramBatchInstructorRole::class)],
        ], ['instructorId.in' => 'Choose somebody who works in this school.'], [
            'instructorId' => 'instructor',
            'instructorRole' => 'role',
        ]);

        try {
            $assign->assign(
                $batch,
                User::query()->findOrFail((int) $this->instructorId),
                ProgramBatchInstructorRole::from($this->instructorRole),
                auth()->user(),
            );
        } catch (InvalidValueException $exception) {
            $this->addError('instructorId', $exception->getMessage());

            return;
        }

        $this->reset('instructorId');
        $this->instructorRole = ProgramBatchInstructorRole::Lead->value;
        $this->notify('The instructor was assigned.');
    }

    public function removeInstructor(int $assignmentId, AssignProgramBatchInstructor $assign): void
    {
        Gate::authorize('update', $this->program);

        $assignment = ProgramBatchInstructor::query()
            ->where('program_batch_id', $this->selectedBatchId)
            ->findOrFail($assignmentId);

        $assign->remove($assignment, auth()->user());
        $this->notify('The instructor was removed.');
    }

    public function render(): View
    {
        $this->program->refresh()->load([
            'batches.sessions.facility',
            'batches.instructors.user:id,name',
            'batches.waitlistEntries' => fn ($query) => $query->open()->with('studentRecord.user:id,name'),
            'participations.studentRecord.user:id,name',
            'participations.staff:id,name',
            'participations.batch',
        ]);

        $canWrite = Gate::allows('update', $this->program);
        $batch = $this->selectedBatch();

        return view('livewire.program-record', [
            'running' => $this->program->participations->filter(fn ($place): bool => $place->status->isRunning()),
            'canWrite' => $canWrite,
            'students' => $canWrite && $this->program->is_active ? $this->attendingLearners() : collect(),
            'staff' => $canWrite && $this->program->is_active ? $this->schoolWorkers() : collect(),
            'batches' => $this->program->batches,
            'selectedBatch' => $batch,
            'facilities' => $canWrite ? Facility::query()->inSchool()->orderBy('name')->get(['id', 'name']) : collect(),
            'instructorRoles' => ProgramBatchInstructorRole::cases(),
            'waitlistStatuses' => ProgramBatchWaitlistStatus::cases(),
        ]);
    }

    private function selectedBatch(): ?ProgramBatch
    {
        if ($this->selectedBatchId === '') {
            return null;
        }

        return ProgramBatch::query()
            ->where('program_id', $this->program->id)
            ->whereKey((int) $this->selectedBatchId)
            ->first();
    }
}
