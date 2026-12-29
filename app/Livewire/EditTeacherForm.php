<?php

namespace App\Livewire;

use App\Enums\StaffDesignation;
use App\Exceptions\InvalidValueException;
use App\Livewire\Concerns\EditsPersonDetails;
use App\Livewire\Concerns\EditsStaffEmploymentDates;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Teacher\TeacherService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Change the identity, contact details, and designation of a member of staff.
 */
class EditTeacherForm extends Component
{
    use EditsPersonDetails;
    use EditsStaffEmploymentDates;
    use WithFileUploads;

    #[Locked]
    public User $teacher;

    public string $designation = '';

    public function mount(): void
    {
        Gate::authorize('update', [$this->teacher, 'teacher']);

        $this->fillPersonDetails($this->teacher);
        $profile = StaffProfile::query()->inSchool()->where('user_id', $this->teacher->id)->first();
        $this->designation = StaffDesignation::fromJobTitle($profile?->job_title)->value;
        $this->fillEmploymentDates($profile);
    }

    public function save(TeacherService $teacherService): void
    {
        Gate::authorize('update', [$this->teacher, 'teacher']);

        $this->trimPersonDetails();
        $rules = [...$this->personDetailRules(), ...$this->employmentDateRules()];
        $rules['email'][] = Rule::unique('users', 'email')->ignore($this->teacher->id);
        $rules['designation'] = ['required', Rule::enum(StaffDesignation::class)];
        $this->validate($rules, $this->employmentDateMessages(), [...$this->personDetailAttributes(), ...$this->employmentDateAttributes(), 'designation' => 'designation']);

        try {
            $teacherService->updateTeacher($this->teacher, [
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

        session()->flash('success', 'The changes were saved.');
        $this->redirectRoute('teachers.show', $this->teacher);
    }

    public function render(): View
    {
        return view('livewire.edit-teacher-form', [
            'designations' => StaffDesignation::cases(),
        ]);
    }
}
