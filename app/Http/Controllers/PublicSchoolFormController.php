<?php

namespace App\Http\Controllers;

use App\Actions\Admissions\RecordPublicSchoolEnquiry;
use App\Enums\AdmissionEnquiryStatus;
use App\Http\Requests\IdentifyPublicSchoolVisitorRequest;
use App\Http\Requests\StorePublicSchoolAdmissionRequest;
use App\Http\Requests\StorePublicSchoolEnquiryRequest;
use App\Models\AcademicLevel;
use App\Models\Program;
use App\Models\School;
use App\Services\ParentApi\ParentApiPhone;
use App\Services\PublicSchool\PublicSchoolAudience;
use App\Services\PublicSchool\PublicSchoolCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSchoolFormController extends Controller
{
    public function __construct(
        private PublicSchoolAudience $audience,
        private PublicSchoolCatalog $catalog,
        private ParentApiPhone $phones,
    ) {}

    public function landing(string $schoolPublicId): View
    {
        $school = $this->school($schoolPublicId);

        return view('public-school.landing', [
            'school' => $school,
        ]);
    }

    public function identify(IdentifyPublicSchoolVisitorRequest $request, string $schoolPublicId): RedirectResponse
    {
        $school = $this->school($schoolPublicId);
        $phone = $this->phones->normalize($request->validated('phone'));
        $audience = $this->audience->forPhone($school, $phone);

        $request->session()->put($this->audience->sessionKey($school), [
            'phone' => $phone,
            'audience' => $audience,
        ]);

        return redirect()->route(
            $audience === 'parent' ? 'public-school.parent' : 'public-school.enquiry',
            $school->public_id,
        );
    }

    public function enquiry(Request $request, string $schoolPublicId): View|RedirectResponse
    {
        $school = $this->school($schoolPublicId);

        if ($this->sessionAudience($request, $school) === 'parent') {
            return redirect()->route('public-school.parent', $school->public_id);
        }

        return view('public-school.enquiry', [
            'school' => $school,
            'classes' => $this->catalog->classes($school),
            'programmes' => $this->catalog->programmes($school),
            'phone' => $this->sessionPhone($request, $school),
            'visit' => $request->boolean('visit'),
        ]);
    }

    public function storeEnquiry(
        StorePublicSchoolEnquiryRequest $request,
        RecordPublicSchoolEnquiry $record,
        string $schoolPublicId,
    ): RedirectResponse {
        $school = $this->school($schoolPublicId);
        $phone = $this->phones->normalize($request->validated('contact_phone'));

        if ($this->audience->forPhone($school, $phone) === 'parent') {
            $request->session()->put($this->audience->sessionKey($school), [
                'phone' => $phone,
                'audience' => 'parent',
            ]);

            return redirect()
                ->route('public-school.parent', $school->public_id)
                ->with('status', 'This number is already enrolled. Use the family forms the school has opened.');
        }

        $level = $this->levelName($school, $request->integer('academic_level_id') ?: null);
        $program = $this->programName($school, $request->integer('program_id') ?: null);
        $intent = $request->validated('intent') === 'visit' ? 'Visit requested' : 'Enquiry';

        $record->record($school, [
            'contact_name' => $request->validated('contact_name'),
            'contact_phone' => $phone,
            'child_name' => $request->validated('child_name'),
            'program_id' => $request->integer('program_id') ?: null,
            'notes' => $this->notes([
                $intent,
                $level !== null ? 'Class: '.$level : null,
                $program !== null ? 'Programme: '.$program : null,
                $request->validated('notes'),
            ]),
        ]);

        return redirect()
            ->route('public-school.enquiry', $school->public_id)
            ->with('status', 'Thank you. The school office has your enquiry.');
    }

    public function admission(Request $request, string $schoolPublicId): View|RedirectResponse
    {
        $school = $this->school($schoolPublicId);

        if ($this->sessionAudience($request, $school) === 'parent') {
            return redirect()->route('public-school.parent', $school->public_id);
        }

        return view('public-school.admission', [
            'school' => $school,
            'classes' => $this->catalog->classes($school),
            'phone' => $this->sessionPhone($request, $school),
        ]);
    }

    public function storeAdmission(
        StorePublicSchoolAdmissionRequest $request,
        RecordPublicSchoolEnquiry $record,
        string $schoolPublicId,
    ): RedirectResponse {
        $school = $this->school($schoolPublicId);
        $phone = $this->phones->normalize($request->validated('contact_phone'));

        if ($this->audience->forPhone($school, $phone) === 'parent') {
            $request->session()->put($this->audience->sessionKey($school), [
                'phone' => $phone,
                'audience' => 'parent',
            ]);

            return redirect()
                ->route('public-school.parent', $school->public_id)
                ->with('status', 'This number is already enrolled. Use the family forms the school has opened.');
        }

        $level = $this->levelName($school, $request->integer('academic_level_id'));

        $record->record($school, [
            'status' => AdmissionEnquiryStatus::Application,
            'contact_name' => $request->validated('contact_name'),
            'contact_phone' => $phone,
            'child_name' => $request->validated('child_name'),
            'notes' => $this->notes([
                'Admission application',
                $level !== null ? 'Class: '.$level : null,
                filled($request->validated('child_date_of_birth'))
                    ? 'Date of birth: '.$request->validated('child_date_of_birth')
                    : null,
                $request->validated('notes'),
            ]),
        ]);

        return redirect()
            ->route('public-school.admission', $school->public_id)
            ->with('status', 'Thank you. The school office has your admission application.');
    }

    public function parentForms(Request $request, string $schoolPublicId): View|RedirectResponse
    {
        $school = $this->school($schoolPublicId);
        $audience = $this->sessionAudience($request, $school);

        if ($audience === null) {
            return redirect()->route('public-school.landing', $school->public_id);
        }

        if ($audience !== 'parent') {
            return redirect()->route('public-school.enquiry', $school->public_id);
        }

        return view('public-school.parent', [
            'school' => $school,
            'forms' => $this->catalog->parentForms($school),
        ]);
    }

    public function fees(Request $request, string $schoolPublicId): View|RedirectResponse
    {
        $school = $this->school($schoolPublicId);
        $audience = $this->sessionAudience($request, $school);

        if ($audience === 'parent') {
            return redirect()->route('public-school.parent', $school->public_id);
        }

        if ($audience === 'outsider') {
            return redirect()->route('public-school.enquiry', $school->public_id);
        }

        return redirect()->route('public-school.landing', $school->public_id);
    }

    private function school(string $schoolPublicId): School
    {
        $school = School::query()->where('public_id', $schoolPublicId)->first();

        abort_if($school === null, 404);

        school_context()->set($school, remember: false);

        return $school;
    }

    private function sessionAudience(Request $request, School $school): ?string
    {
        $audience = $request->session()->get($this->audience->sessionKey($school).'.audience');

        return is_string($audience) ? $audience : null;
    }

    private function sessionPhone(Request $request, School $school): ?string
    {
        $phone = $request->session()->get($this->audience->sessionKey($school).'.phone');

        return is_string($phone) ? $phone : null;
    }

    private function levelName(School $school, ?int $levelId): ?string
    {
        if ($levelId === null || $levelId === 0) {
            return null;
        }

        return AcademicLevel::query()
            ->where('school_id', $school->id)
            ->whereKey($levelId)
            ->value('name');
    }

    private function programName(School $school, ?int $programId): ?string
    {
        if ($programId === null || $programId === 0) {
            return null;
        }

        return Program::query()
            ->where('school_id', $school->id)
            ->whereKey($programId)
            ->value('name');
    }

    /**
     * @param  list<string|null>  $parts
     */
    private function notes(array $parts): ?string
    {
        $text = collect($parts)
            ->map(fn (?string $part): string => trim((string) $part))
            ->filter()
            ->implode("\n");

        return $text === '' ? null : $text;
    }
}
