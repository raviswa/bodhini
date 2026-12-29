<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Component;

class ShowTeacherProfile extends Component
{
    public User $teacher;

    public function render(): View
    {
        $profile = $this->teacher->staffProfiles()->inSchool()->first();

        return view('livewire.show-teacher-profile', [
            'designation' => $profile?->job_title
                ?? ($this->teacher->hasRole(Role::Teacher) ? 'Teacher' : 'Not set'),
            'fromDate' => $profile?->joined_on,
            'toDate' => $profile?->employmentEndedOn(),
        ]);
    }
}
