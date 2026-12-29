<?php

namespace App\Livewire;

use App\Enums\AcademicStructureStatus;
use App\Exceptions\ApplicationException;
use App\Livewire\Concerns\EditsPersonDetails;
use App\Models\AcademicCycleSection;
use App\Models\Program;
use App\Models\ProgramBatch;
use App\Models\User;
use App\Services\Student\StudentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admit a learner into a section (when classes/sections are on) or a
 * programme batch (enrichment-only campuses).
 */
class CreateStudentForm extends Component
{
    use EditsPersonDetails;
    use WithFileUploads;

    #[Locked]
    public bool $sectionsEnabled = true;

    /** @var array<int, array{id: int, label: string}> */
    #[Locked]
    public array $cycleSections = [];

    /** @var array<int, array{id: int, label: string}> */
    #[Locked]
    public array $programs = [];

    /** @var array<int, array{id: int, program_id: int, label: string}> */
    #[Locked]
    public array $batches = [];

    public string $academicCycleSectionId = '';

    public string $programId = '';

    public string $programBatchId = '';

    public string $admissionNumber = '';

    public string $admissionDate = '';

    public function mount(): void
    {
        Gate::authorize('create', [User::class, 'student']);

        $this->admissionDate = school_today()->toDateString();
        $school = current_school();
        $this->fillLocationFromSchool($school);
        $this->sectionsEnabled = $school !== null && modules()->enabled('sections', $school);

        if ($this->sectionsEnabled) {
            $this->cycleSections = AcademicCycleSection::inSchool()
                ->with('academicLevel')
                ->where('academic_year_id', current_academic_year_id())
                ->where('status', AcademicStructureStatus::Active)
                ->orderBy('position')
                ->orderBy('name')
                ->get()
                ->map(fn (AcademicCycleSection $cycleSection): array => [
                    'id' => $cycleSection->id,
                    'label' => $cycleSection->academicLevel->name.' · '.($cycleSection->label ?? $cycleSection->name),
                ])
                ->all();

            return;
        }

        $this->programs = Program::inSchool()
            ->active()
            ->orderBy('name')
            ->get()
            ->map(fn (Program $program): array => [
                'id' => $program->id,
                'label' => $program->name,
            ])
            ->all();

        $this->batches = ProgramBatch::inSchool()
            ->active()
            ->orderBy('name')
            ->get()
            ->map(fn (ProgramBatch $batch): array => [
                'id' => $batch->id,
                'program_id' => $batch->program_id,
                'label' => $batch->name,
            ])
            ->all();
    }

    public function updatedProgramId(): void
    {
        $this->programBatchId = '';
    }

    public function save(StudentService $studentService): void
    {
        Gate::authorize('create', [User::class, 'student']);

        $this->trimPersonDetails();
        $this->admissionNumber = trim($this->admissionNumber);

        $placementRules = $this->sectionsEnabled
            ? [
                'academicCycleSectionId' => ['required', 'integer', Rule::in(array_column($this->cycleSections, 'id'))],
            ]
            : [
                'programId' => ['required', 'integer', Rule::in(array_column($this->programs, 'id'))],
                'programBatchId' => [
                    'required',
                    'integer',
                    Rule::in(collect($this->batches)
                        ->where('program_id', (int) $this->programId)
                        ->pluck('id')
                        ->all()),
                ],
            ];

        $placementMessages = $this->sectionsEnabled
            ? [
                'academicCycleSectionId.required' => $this->cycleSections === []
                    ? 'No '.strtolower(school_term('section', 'section')).' is active this year, so there is nowhere to admit the learner yet.'
                    : 'Choose the section the learner joins.',
                'academicCycleSectionId.in' => 'Choose an active section of the current year.',
            ]
            : [
                'programId.required' => $this->programs === []
                    ? 'No programme is open yet, so there is nowhere to admit the learner.'
                    : 'Choose the programme the learner joins.',
                'programId.in' => 'Choose an open programme.',
                'programBatchId.required' => 'Choose the batch the learner joins.',
                'programBatchId.in' => 'Choose an open batch of that programme.',
            ];

        $this->validate($this->personDetailRules() + $placementRules + [
            'admissionNumber' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('student_records', 'admission_number')->where('school_id', current_school_id()),
            ],
            'admissionDate' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.school_today()->toDateString()],
        ], $placementMessages, $this->personDetailAttributes() + [
            'admissionNumber' => 'admission number',
            'admissionDate' => 'date of admission',
            'programId' => 'programme',
            'programBatchId' => 'batch',
        ]);

        $payload = $this->personDetails() + [
            'admission_number' => $this->admissionNumber === '' ? null : $this->admissionNumber,
            'admission_date' => $this->admissionDate,
        ];

        if ($this->sectionsEnabled) {
            $payload['academic_cycle_section_id'] = (int) $this->academicCycleSectionId;
        } else {
            $payload['program_id'] = (int) $this->programId;
            $payload['program_batch_id'] = (int) $this->programBatchId;
        }

        try {
            $student = $studentService->createStudent($payload);
        } catch (ValidationException $exception) {
            $this->showPersonDetailErrors($exception);

            return;
        } catch (ApplicationException $exception) {
            $this->addError(
                $this->sectionsEnabled ? 'academicCycleSectionId' : 'programBatchId',
                $exception->getMessage(),
            );

            return;
        }

        session()->flash('success', $student->isAwaitingInvitationAcceptance()
            ? "{$student->name} was admitted. We emailed them a link to set a password."
            : "{$student->name} was admitted and can sign in with their existing password.");

        if (Gate::allows('view', [$student, 'student'])) {
            $this->redirectRoute('students.show', $student);

            return;
        }

        $this->redirectRoute('students.create');
    }

    public function render(): View
    {
        return view('livewire.create-student-form');
    }
}
