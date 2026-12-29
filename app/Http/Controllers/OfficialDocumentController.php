<?php

namespace App\Http\Controllers;

use App\Enums\OfficialDocumentTemplate;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\Documents\OfficialDocuments;
use App\Services\User\UserService;
use Illuminate\Contracts\View\View;

/**
 * List and open the certificates and letters a school issues.
 */
class OfficialDocumentController extends Controller
{
    public function __construct(private OfficialDocuments $documents, private UserService $users) {}

    public function forTeacher(User $teacher): View
    {
        $this->authorizeTeacher($teacher);

        return $this->index($teacher, 'teachers', $teacher, $this->teacherCrumbs($teacher));
    }

    public function showForTeacher(User $teacher, string $template): View
    {
        $this->authorizeTeacher($teacher);

        return $this->show($teacher, 'teachers', $teacher, $template, $this->teacherCrumbs($teacher));
    }

    public function forStaffProfile(StaffProfile $staffProfile): View
    {
        $this->authorize('update', $staffProfile);
        $staff = $staffProfile->user()->firstOrFail();

        return $this->index($staff, 'staff-profiles', $staffProfile, $this->profileCrumbs($staffProfile, $staff));
    }

    public function showForStaffProfile(StaffProfile $staffProfile, string $template): View
    {
        $this->authorize('update', $staffProfile);
        $staff = $staffProfile->user()->firstOrFail();

        return $this->show($staff, 'staff-profiles', $staffProfile, $template, $this->profileCrumbs($staffProfile, $staff));
    }

    public function forStudent(User $student): View
    {
        $this->authorizeStudent($student);

        return $this->index($student, 'students', $student, $this->studentCrumbs($student));
    }

    public function showForStudent(User $student, string $template): View
    {
        $this->authorizeStudent($student);

        return $this->show($student, 'students', $student, $template, $this->studentCrumbs($student));
    }

    /**
     * @param  array<int, array<int|string, string>>  $crumbs
     */
    private function index(User $person, string $area, User|StaffProfile $subject, array $crumbs): View
    {
        $actor = auth()->user();
        $templates = $area === 'students' ? OfficialDocumentTemplate::forLearners() : OfficialDocumentTemplate::forStaff();
        $items = [];

        foreach ($templates as $template) {
            if (!$this->documents->mayIssue($actor, $person, $template)) {
                continue;
            }

            $refusal = $this->documents->refusal($person, $template);

            if ($template === OfficialDocumentTemplate::InternshipCertificate && $refusal !== null) {
                continue;
            }

            $items[] = [
                'template' => $template,
                'refusal' => $refusal,
                'url' => $template === OfficialDocumentTemplate::ExperienceCertificate
                    ? route($area.'.experience-certificate', $subject)
                    : route($area.'.documents.show', [$subject, $template->value]),
            ];
        }

        return view('pages.documents.index', [
            'person' => $person,
            'items' => $items,
            'breadcrumbs' => [...$crumbs, ['text' => 'Certificates and letters', 'active']],
        ]);
    }

    /**
     * @param  array<int, array<int|string, string>>  $crumbs
     */
    private function show(User $person, string $area, User|StaffProfile $subject, string $template, array $crumbs): View
    {
        $kind = OfficialDocumentTemplate::tryFrom($template);
        abort_if($kind === null || $kind === OfficialDocumentTemplate::ExperienceCertificate || $kind->isForStaff() === ($area === 'students'), 404);
        abort_unless($this->documents->mayIssue(auth()->user(), $person, $kind), 403);

        return view('pages.documents.show', [
            'person' => $person,
            'template' => $kind,
            'breadcrumbs' => [
                ...$crumbs,
                ['href' => route($area.'.documents.index', $subject), 'text' => 'Certificates and letters'],
                ['text' => $kind->label(), 'active'],
            ],
        ]);
    }

    private function authorizeTeacher(User $teacher): void
    {
        $this->authorize('update', [$teacher, 'teacher']);
        abort_unless($this->documents->mayIssueForStaff(auth()->user(), $teacher), 404);
    }

    private function authorizeStudent(User $student): void
    {
        $this->users->verifyUserIsOfRoleElseNotFound($student, 'student');
        $this->authorize('update', [$student, 'student']);
        abort_unless($this->documents->mayIssueForLearner(auth()->user(), $student), 404);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function teacherCrumbs(User $teacher): array
    {
        return [
            ['href' => route('dashboard'), 'text' => 'Dashboard'],
            ['href' => route('teachers.index'), 'text' => 'Teachers'],
            ['href' => route('teachers.show', $teacher), 'text' => (string) $teacher->name],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function profileCrumbs(StaffProfile $profile, User $staff): array
    {
        return [
            ['href' => route('dashboard'), 'text' => 'Dashboard'],
            ['href' => route('staff-profiles.index'), 'text' => 'Staff directory'],
            ['href' => route('staff-profiles.show', $profile), 'text' => (string) $staff->name],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function studentCrumbs(User $student): array
    {
        return [
            ['href' => route('dashboard'), 'text' => 'Dashboard'],
            ['href' => route('students.index'), 'text' => 'Students'],
            ['href' => route('students.show', $student), 'text' => (string) $student->name],
        ];
    }
}
