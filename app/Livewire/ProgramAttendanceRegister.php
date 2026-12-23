<?php

namespace App\Livewire;

use App\Actions\Attendance\RecordProgramAttendance;
use App\Enums\AttendanceDayMode;
use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceEventType;
use App\Enums\Feature;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramType;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\AttendanceDay;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\StudentRecord;
use App\Services\Attendance\ProgrammeScopeKey;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Programme-scoped In/Out register: Core (preschool) or enrichment programmes.
 */
class ProgramAttendanceRegister extends Component
{
    use DispatchesStatusNotifications;

    /** @var 'core'|'enrichment' */
    public string $family = 'core';

    #[Url(as: 'program_id', except: '')]
    public string $programId = '';

    #[Url(as: 'attended_on')]
    public string $attendedOn = '';

    public ?string $feedback = null;

    public function mount(string $family = 'core'): void
    {
        abort_unless(features()->enabled(Feature::Attendance), 404);
        Gate::authorize('read attendance');

        $this->family = $family === 'enrichment' ? 'enrichment' : 'core';
        $this->attendedOn = $this->attendedOn !== '' ? $this->attendedOn : now()->toDateString();

        if ($this->programId === '') {
            $first = $this->programs()->first();
            $this->programId = $first ? (string) $first->id : '';
        }
    }

    public function checkIn(int $studentRecordId, RecordProgramAttendance $record): void
    {
        $this->mark($studentRecordId, AttendanceEventType::CheckIn, $record);
    }

    public function checkOut(int $studentRecordId, RecordProgramAttendance $record): void
    {
        $this->mark($studentRecordId, AttendanceEventType::CheckOut, $record);
    }

    public function markAbsent(int $studentRecordId, RecordProgramAttendance $record): void
    {
        $this->mark($studentRecordId, AttendanceEventType::MarkAbsent, $record);
    }

    public function render(): View
    {
        $program = $this->selectedProgram();
        $rows = $program === null ? collect() : $this->rowsFor($program);

        return view('livewire.program-attendance-register', [
            'programs' => $this->programs(),
            'program' => $program,
            'rows' => $rows,
            'heading' => $this->family === 'core' ? 'Day programme attendance' : 'Programmes attendance',
        ]);
    }

    /**
     * @return Collection<int, Program>
     */
    private function programs(): Collection
    {
        $types = $this->family === 'core'
            ? ProgramType::dayProgrammeAttendanceTypes()
            : ProgramType::enrichmentAttendanceTypes();

        return Program::query()
            ->inSchool()
            ->active()
            ->whereIn('type', array_map(fn (ProgramType $t): string => $t->value, $types))
            ->orderBy('name')
            ->get();
    }

    private function selectedProgram(): ?Program
    {
        if ($this->programId === '') {
            return null;
        }

        return $this->programs()->firstWhere('id', (int) $this->programId);
    }

    /**
     * @return Collection<int, array{participation: ProgramParticipation, student: StudentRecord, day: ?AttendanceDay}>
     */
    private function rowsFor(Program $program): Collection
    {
        $day = Carbon::parse($this->attendedOn)->toDateString();

        $participations = ProgramParticipation::query()
            ->with(['studentRecord.user'])
            ->where('school_id', current_school_id())
            ->where('program_id', $program->id)
            ->where('status', ParticipationStatus::Active)
            ->where(function ($q) use ($day): void {
                $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $day);
            })
            ->where(function ($q) use ($day): void {
                $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $day);
            })
            ->orderBy('id')
            ->get();

        $scopeKeys = collect($participations->all())
            ->map(fn (ProgramParticipation $participation): string => ProgrammeScopeKey::forParticipation(
                $participation->program_batch_id,
                (int) $participation->program_id,
            ))
            ->push(ProgrammeScopeKey::forProgram($program->id))
            ->unique()
            ->values()
            ->all();

        $days = AttendanceDay::query()
            ->where('school_id', current_school_id())
            ->whereIn('programme_scope_key', $scopeKeys)
            ->whereDate('attended_on', $day)
            ->where('subject_type', 'student_record')
            ->whereIn('subject_id', $participations->pluck('student_record_id'))
            ->get()
            ->groupBy('subject_id');

        return $participations->map(function (ProgramParticipation $participation) use ($days, $program): array {
            $scope = ProgrammeScopeKey::forParticipation(
                $participation->program_batch_id,
                (int) $participation->program_id,
            );
            $legacy = ProgrammeScopeKey::forProgram($program->id);
            $subjectDays = $days->get($participation->student_record_id, collect());
            $dayRow = $subjectDays->firstWhere('programme_scope_key', $scope)
                ?? $subjectDays->firstWhere('programme_scope_key', $legacy);

            return [
                'participation' => $participation,
                'student' => $participation->studentRecord,
                'day' => $dayRow,
            ];
        });
    }

    private function mark(int $studentRecordId, AttendanceEventType $type, RecordProgramAttendance $record): void
    {
        Gate::authorize('take attendance');

        $this->validate([
            'programId' => ['required', 'integer'],
            'attendedOn' => ['required', 'date'],
        ]);

        $program = $this->selectedProgram();

        if ($program === null) {
            $this->feedback = 'Choose a programme first.';

            return;
        }

        $student = StudentRecord::query()->inSchool()->findOrFail($studentRecordId);
        $at = Carbon::parse($this->attendedOn)->setTimeFrom(now());

        if ($type === AttendanceEventType::MarkAbsent) {
            $arrived = AttendanceDay::query()
                ->inSchool()
                ->where('subject_type', 'student_record')
                ->where('subject_id', $student->id)
                ->where('program_id', $program->id)
                ->whereDate('attended_on', $at->toDateString())
                ->whereNotNull('first_in_at')
                ->exists();

            if ($arrived) {
                $this->feedback = 'This child has already checked in today.';

                return;
            }
        }

        $types = $this->family === 'core'
            ? ProgramType::dayProgrammeAttendanceTypes()
            : ProgramType::enrichmentAttendanceTypes();

        $result = $record->record(
            $student,
            current_school(),
            $type,
            (int) $program->id,
            $at,
            typeFilter: $types,
            mode: AttendanceDayMode::InOut,
            actor: auth()->user(),
        );

        if (isset($result['status']) && $result['status'] === 'none') {
            $this->feedback = 'This child is not active in that programme.';
            $this->notify($this->feedback, 'danger');

            return;
        }

        if (isset($result['status']) && $result['status'] === 'ambiguous') {
            $this->feedback = 'Choose which programme this scan belongs to.';
            $this->notify($this->feedback, 'danger');

            return;
        }

        $status = $result['day']->status instanceof AttendanceDayStatus
            ? $result['day']->status->label()
            : (string) $result['day']->status;

        $this->feedback = $type->label().' recorded ('.$status.').';
        $this->notify($this->feedback);
    }
}
