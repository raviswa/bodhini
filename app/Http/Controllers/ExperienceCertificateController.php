<?php

namespace App\Http\Controllers;

use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Staff\ExperienceCertificate;
use Illuminate\Contracts\View\View;

/**
 * Issue the experience certificate of a member of staff.
 */
class ExperienceCertificateController extends Controller
{
    public function __construct(private ExperienceCertificate $certificates) {}

    /**
     * Open the certificate from the teachers and staff list.
     */
    public function forTeacher(User $teacher): View
    {
        $this->authorize('update', [$teacher, 'teacher']);
        abort_unless($this->certificates->mayIssue(auth()->user(), $teacher), 404);

        return view('pages.teacher.experience-certificate', [
            'staff' => $teacher,
            'breadcrumbs' => [
                ['href' => route('dashboard'), 'text' => 'Dashboard'],
                ['href' => route('teachers.index'), 'text' => 'Teachers'],
                ['href' => route('teachers.show', $teacher), 'text' => $teacher->name],
                ['text' => 'Experience certificate', 'active'],
            ],
        ]);
    }

    /**
     * Open the certificate from an employment record, including one of somebody who left.
     */
    public function forStaffProfile(StaffProfile $staffProfile): View
    {
        $this->authorize('update', $staffProfile);
        $staff = $staffProfile->user()->firstOrFail();

        return view('pages.teacher.experience-certificate', [
            'staff' => $staff,
            'breadcrumbs' => [
                ['href' => route('dashboard'), 'text' => 'Dashboard'],
                ['href' => route('staff-profiles.index'), 'text' => 'Staff directory'],
                ['href' => route('staff-profiles.show', $staffProfile), 'text' => $staff->name],
                ['text' => 'Experience certificate', 'active'],
            ],
        ]);
    }
}
