<?php

namespace App\Livewire;

use App\Enums\StaffDesignation;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\EditsPersonDetails;
use App\Livewire\Concerns\EditsStaffEmploymentDates;
use App\Models\User;
use App\Services\Teacher\TeacherService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Add a member of staff to the school and invite them to set a password.
 */
class CreateTeacherForm extends Component
{
    use EditsPersonDetails;
    use EditsStaffEmploymentDates;
    use WithFileUploads;

    public string $designation = '';

    public function mount(): void
    {
        Gate::authorize('create', [User::class, 'teacher']);

        $this->designation = StaffDesignation::Teacher->value;
        $this->fromDate = school_today()->toDateString();
        $this->fillLocationFromSchool(current_school());
    }

    public function save(TeacherService $teacherService): void
    {
        Gate::authorize('create', [User::class, 'teacher']);

        $this->trimPersonDetails();
        $rules = [...$this->personDetailRules(), ...$this->employmentDateRules()];
        $rules['designation'] = ['required', Rule::enum(StaffDesignation::class)];
        $this->validate($rules, $this->employmentDateMessages(), [...$this->personDetailAttributes(), ...$this->employmentDateAttributes(), 'designation' => 'designation']);

        try {
            $teacher = $teacherService->createTeacher([
                ...$this->personDetails(),
                ...$this->employmentDates(),
                'designation' => $this->designation,
            ]);
        } catch (ValidationException $exception) {
            $this->showPersonDetailErrors($exception);

            return;
        } catch (InvalidValueException $exception) {
            $this->addError($this->employmentDateErrorField($exception->getMessage()), $exception->getMessage());

            return;
        }

        session()->flash('success', $teacher->isAwaitingInvitationAcceptance()
            ? "{$teacher->name} was added. We emailed them a link to set a password."
            : "{$teacher->name} was added and can sign in with their existing password.");

        if (Gate::allows('view', [$teacher, 'teacher'])) {
            $this->redirectRoute('teachers.show', $teacher);

            return;
        }

        $this->redirectRoute('teachers.create');
    }

    public function render(): View
    {
        return view('livewire.create-teacher-form', [
            'designations' => StaffDesignation::cases(),
        ]);
    }
}
