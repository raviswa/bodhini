<?php

namespace Tests\Feature;

use App\Actions\Enrollment\TransferEnrollment;
use App\Actions\Finance\ChargeStudent;
use App\Actions\Portal\SubmitPortalRequest;
use App\Enums\AccountStatus;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\Feature;
use App\Enums\NoticeRecipientState;
use App\Enums\NoticeStatus;
use App\Enums\PortalArea;
use App\Enums\PortalRequestStatus;
use App\Enums\PortalRequestType;
use App\Enums\ResultApprovalStatus;
use App\Enums\Role;
use App\Enums\TimetableStatus;
use App\Exceptions\InvalidValueException;
use App\Livewire\Layouts\Menu;
use App\Models\AttendanceRecord;
use App\Models\CourseOffering;
use App\Models\Notice;
use App\Models\NoticeRecipient;
use App\Models\Organization;
use App\Models\PortalRequest;
use App\Models\ResultSnapshot;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\Timetable;
use App\Models\User;
use App\Services\Portal\PortalAccess;
use App\Services\Portal\PortalSummary;
use App\Services\School\SchoolContext;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The portal reads what the school published, for the student and for the
 * guardians of that student, and for nobody else.
 */
class PortalTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /** @var array<int, CourseOffering> */
    private array $courseOfferings = [];

    public function test_a_student_reads_their_own_enrollment(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();

        $this->assertTrue(app(PortalAccess::class)->canRead($enrollment->user, $enrollment));
    }

    public function test_a_graduate_can_open_the_portal_and_the_documents_page(): void
    {
        $enrollment = $this->graduatedEnrollment();

        $this->get(route('portal.overview'))->assertOk()->assertSee('Graduated');
        $this->get(route('portal.notification-preferences.edit'))->assertOk();
        $this->get(route('portal.documents.index', $enrollment))->assertOk();
        $this->get(route('portal.invoices.index', $enrollment))->assertOk();
    }

    public function test_a_graduate_keeps_portal_access_without_a_staff_campus_membership(): void
    {
        $enrollment = $this->graduatedEnrollment();
        $enrollment->user->schoolMemberships()->delete();

        $this->get(route('portal.overview'))->assertOk();
        $this->get(route('portal.documents.index', $enrollment))->assertOk();
    }

    public function test_a_graduate_cannot_read_another_familys_documents(): void
    {
        $other = $this->enrollment();
        $this->graduatedEnrollment();

        $this->get(route('portal.documents.index', $other))->assertForbidden();
    }

    public function test_a_graduate_is_still_blocked_from_staff_routes(): void
    {
        $this->graduatedEnrollment();

        $this->get(route('students.index'))->assertRedirect(route('dashboard'));
    }

    public function test_a_graduates_suspended_account_cannot_use_the_portal(): void
    {
        $enrollment = $this->graduatedEnrollment();
        $enrollment->user->forceFill(['account_status' => AccountStatus::Suspended])->save();

        $this->get(route('portal.documents.index', $enrollment))->assertForbidden();
        $this->assertGuest();
    }

    public function test_a_graduate_cannot_open_a_closed_portal_or_documents_area(): void
    {
        $enrollment = $this->graduatedEnrollment();
        features()->disable(Feature::Portal);

        $this->get(route('portal.documents.index', $enrollment))->assertForbidden();

        features()->enable(Feature::Portal, config: [PortalArea::Documents->value => false]);

        $this->get(route('portal.documents.index', $enrollment))->assertNotFound();
    }

    public function test_a_graduate_can_download_only_notice_attachments_addressed_to_them(): void
    {
        Storage::fake('local');
        $enrollment = $this->graduatedEnrollment();
        $path = 'notice-attachments/'.$enrollment->school_id.'/graduate-guide.pdf';
        Storage::disk('local')->put($path, 'Graduate guide');
        $notice = Notice::create([
            'school_id' => $enrollment->school_id,
            'title' => 'Graduate guide',
            'content' => 'Keep your official records.',
            'start_date' => now()->toDateString(),
            'stop_date' => now()->addWeek()->toDateString(),
            'status' => NoticeStatus::Published,
            'active' => true,
            'attachment' => $path,
            'attachment_disk' => 'local',
            'attachment_name' => 'graduate-guide.pdf',
            'attachment_mime_type' => 'application/pdf',
            'attachment_size' => Storage::disk('local')->size($path),
        ]);

        $this->get(route('notices.attachments.download', $notice))->assertForbidden();

        NoticeRecipient::create([
            'notice_id' => $notice->id,
            'user_id' => $enrollment->user_id,
            'state' => NoticeRecipientState::Delivered,
            'delivered_at' => now(),
        ]);

        $this->get(route('notices.attachments.download', $notice))->assertOk()->assertDownload('graduate-guide.pdf');
    }

    public function test_an_enrollment_the_upgrade_could_not_place_stays_out_of_the_portal(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $enrollment->forceFill(['school_id' => null])->save();
        $this->memberOf($this->workingSchool(), $enrollment->user);

        $this->assertFalse(app(PortalAccess::class)->canRead($enrollment->user, $enrollment));
        $this->assertTrue(app(PortalAccess::class)->enrollmentsFor($enrollment->user)->isEmpty());

        $this->actingAs($enrollment->user)->get(route('portal.overview'))->assertNotFound();
        $this->actingAs($enrollment->user)->get(route('portal.notification-preferences.edit'))->assertNotFound();
    }

    public function test_a_guardian_reads_the_enrollment_of_their_child(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $guardian = $this->guardianOf($enrollment);

        $access = app(PortalAccess::class);

        $this->assertTrue($access->canRead($guardian, $enrollment));
        $this->assertSame([$enrollment->id], $access->enrollmentsFor($guardian)->pluck('id')->all());
    }

    public function test_a_guardian_with_two_children_reads_both(): void
    {
        $this->unauthorized_user();
        $first = $this->enrollment();
        $second = $this->enrollment();
        $guardian = $this->guardianOf($first);
        $guardian->parentRecord->students()->syncWithoutDetaching($second->user);

        $enrollments = app(PortalAccess::class)->enrollmentsFor($guardian->fresh());

        $this->assertSame([$first->id, $second->id], $enrollments->pluck('id')->sort()->values()->all());
    }

    public function test_a_stranger_reads_nothing(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $stranger = $this->memberOf($this->workingSchool());

        $access = app(PortalAccess::class);

        $this->assertFalse($access->canRead($stranger, $enrollment));
        $this->assertSame([], $access->enrollmentsFor($stranger)->pluck('id')->all());
    }

    public function test_a_closed_portal_reads_nothing(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        features()->disable(Feature::Portal);

        $this->assertFalse(app(PortalAccess::class)->canRead($enrollment->user, $enrollment));
    }

    public function test_a_portal_reader_cannot_read_a_child_at_a_closed_campus(): void
    {
        $openCampus = $this->workingSchool();
        $closedCampus = School::factory()->create();
        $enrollment = StudentRecord::factory()->create(['school_id' => $closedCampus->id]);
        $guardian = $this->guardianOf($enrollment);

        features()->disable(Feature::Portal, $closedCampus->id);
        school_context()->set($openCampus, remember: false);

        $this->assertSame($closedCampus->id, $enrollment->school_id);
        $this->assertFalse(app(PortalAccess::class)->canRead($guardian, $enrollment));
    }

    public function test_a_family_still_reads_the_school_a_child_transferred_from(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $guardian = $this->guardianOf($enrollment);
        app(ChargeStudent::class)->charge($enrollment, 120, 'Unpaid term fees');
        $newSchool = School::factory()->create(['organization_id' => Organization::factory()->create()->id]);

        $newEnrollment = app(TransferEnrollment::class)->transfer($enrollment->fresh(), $newSchool, reason: 'Family moved city');

        $access = app(PortalAccess::class);
        $left = $enrollment->fresh();
        $this->assertSame(EnrollmentStatus::Transferred, $left->status);
        $this->assertTrue($access->canRead($guardian, $left));
        $this->assertContains($left->id, $access->enrollmentsFor($guardian)->pluck('id')->all());
        $this->assertContains($newEnrollment->id, $access->enrollmentsFor($guardian)->pluck('id')->all());

        $this->actingAs($guardian)
            ->get(route('portal.invoices.index', $left))
            ->assertOk()
            ->assertSee(money_text(120.0));
    }

    public function test_an_archived_enrollment_stays_out_of_the_portal(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $guardian = $this->guardianOf($enrollment);
        $enrollment->forceFill(['status' => EnrollmentStatus::Archived])->save();

        $this->assertFalse(app(PortalAccess::class)->canRead($guardian, $enrollment->fresh()));
    }

    public function test_a_school_closes_one_area_and_keeps_the_rest(): void
    {
        $this->unauthorized_user();
        features()->enable(Feature::Portal, config: [PortalArea::Invoices->value => false]);

        $access = app(PortalAccess::class);

        $this->assertFalse($access->areaIsOpen(PortalArea::Invoices));
        $this->assertTrue($access->areaIsOpen(PortalArea::Results));
    }

    public function test_matching_school_features_control_their_portal_areas(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $access = app(PortalAccess::class);

        foreach ([
            [Feature::Attendance, PortalArea::Attendance],
            [Feature::Events, PortalArea::Calendar],
        ] as [$feature, $area]) {
            features()->enable($feature, $enrollment->school_id);
            $this->assertTrue($access->areaIsOpen($area, $enrollment->school_id));

            features()->disable($feature, $enrollment->school_id);
            $this->assertFalse($access->areaIsOpen($area, $enrollment->school_id));
        }
    }

    public function test_only_published_results_reach_the_family(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $subject = Subject::factory()->create(['school_id' => $this->workingSchool()->id]);
        $this->publishedResult($enrollment, $subject, 55);
        $this->publishedResult($enrollment, $subject, 71, revision: 2);

        $results = app(PortalSummary::class)->results($enrollment);

        $this->assertSame(1, $results->count());
        $this->assertSame(71.0, $results->first()->percentage);
    }

    public function test_a_pending_result_does_not_replace_the_last_approved_result(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $subject = Subject::factory()->create(['school_id' => $this->workingSchool()->id]);
        $approved = $this->publishedResult($enrollment, $subject, 55);
        ResultSnapshot::create([
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'course_offering_id' => $approved->course_offering_id,
            'revision' => 2,
            'percentage' => 71,
            'payload' => ['percentage' => 71],
            'approval_status' => ResultApprovalStatus::Pending,
            'published_at' => now(),
        ]);

        $results = app(PortalSummary::class)->results($enrollment);

        $this->assertSame(1, $results->count());
        $this->assertSame(55.0, $results->first()->percentage);
    }

    public function test_only_current_published_notices_reach_the_family(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $this->assertNotNull($enrollment->user_id);
        $published = Notice::create([
            'school_id' => $enrollment->school_id,
            'title' => 'Current notice',
            'content' => 'Current message.',
            'start_date' => now()->toDateString(),
            'stop_date' => now()->addWeek()->toDateString(),
            'status' => NoticeStatus::Published,
        ]);
        $superseded = Notice::create([
            'school_id' => $enrollment->school_id,
            'title' => 'Old notice',
            'content' => 'Old message.',
            'start_date' => now()->toDateString(),
            'stop_date' => now()->addWeek()->toDateString(),
            'status' => NoticeStatus::Superseded,
        ]);
        NoticeRecipient::create(['notice_id' => $published->id, 'user_id' => $enrollment->user_id, 'state' => NoticeRecipientState::Delivered]);
        NoticeRecipient::create(['notice_id' => $superseded->id, 'user_id' => $enrollment->user_id, 'state' => NoticeRecipientState::Delivered]);

        $notices = app(PortalSummary::class)->notices($enrollment);

        $this->assertSame([$published->id], $notices->pluck('notice_id')->all());
    }

    public function test_a_guardian_sees_notices_sent_to_them_beside_the_childs_notices(): void
    {
        features()->enable(Feature::Portal);
        $enrollment = $this->enrollment();
        $guardian = $this->guardianOf($enrollment);
        $otherCampus = School::factory()->create();
        $notice = fn (string $title, int $schoolId): Notice => Notice::create([
            'school_id' => $schoolId,
            'title' => $title,
            'content' => 'Message.',
            'start_date' => now()->toDateString(),
            'stop_date' => now()->addWeek()->toDateString(),
            'status' => NoticeStatus::Published,
        ]);
        $toChild = $notice('Sent to the child', $enrollment->school_id);
        $toGuardian = $notice('Sent to the guardian', $enrollment->school_id);
        $toBoth = $notice('Sent to both', $enrollment->school_id);
        $elsewhere = $notice('Sent by another campus', $otherCampus->id);
        NoticeRecipient::create(['notice_id' => $toChild->id, 'user_id' => $enrollment->user_id, 'state' => NoticeRecipientState::Delivered]);
        NoticeRecipient::create(['notice_id' => $toGuardian->id, 'user_id' => $guardian->id, 'state' => NoticeRecipientState::Delivered]);
        NoticeRecipient::create(['notice_id' => $toBoth->id, 'user_id' => $enrollment->user_id, 'state' => NoticeRecipientState::Delivered]);
        NoticeRecipient::create(['notice_id' => $toBoth->id, 'user_id' => $guardian->id, 'state' => NoticeRecipientState::Delivered]);
        NoticeRecipient::create(['notice_id' => $elsewhere->id, 'user_id' => $guardian->id, 'state' => NoticeRecipientState::Delivered]);

        $notices = app(PortalSummary::class)->notices($enrollment, $guardian);

        $this->assertEqualsCanonicalizing([$toChild->id, $toGuardian->id, $toBoth->id], $notices->pluck('notice_id')->all());
        $this->assertSame([$toChild->id, $toBoth->id], app(PortalSummary::class)->notices($enrollment)->pluck('notice_id')->sort()->values()->all());

        $this->actingAs($guardian)
            ->get(route('portal.notices.index', $enrollment))
            ->assertOk()
            ->assertSee('Sent to the guardian')
            ->assertSee('Sent to the child')
            ->assertDontSee('Sent by another campus');
    }

    public function test_a_closed_results_area_shows_no_results(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $subject = Subject::factory()->create(['school_id' => $this->workingSchool()->id]);
        $this->publishedResult($enrollment, $subject, 71);
        features()->enable(Feature::Portal, config: [PortalArea::Results->value => false]);

        $this->assertTrue(app(PortalSummary::class)->results($enrollment)->isEmpty());
    }

    public function test_the_family_sees_the_attendance_rate(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        AttendanceRecord::create([
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'academic_year_id' => current_academic_year_id(),
            'academic_period_id' => current_academic_period_id(),
            'attended_on' => now()->subDay()->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);

        $attendance = app(PortalSummary::class)->attendance($enrollment);

        $this->assertSame(1, $attendance['recorded']);
        $this->assertSame(100.0, $attendance['rate']);
    }

    public function test_a_family_sees_what_a_campus_they_left_is_still_owed(): void
    {
        $source = $this->workingSchool();
        $source->forceFill(['name' => 'North Campus'])->save();
        $destination = School::factory()->create(['organization_id' => $source->organization_id]);
        features()->enable(Feature::Portal, $destination->id, config: [PortalArea::Invoices->value => true]);
        $enrollment = $this->enrollment();
        $guardian = $this->guardianOf($enrollment);
        app(ChargeStudent::class)->charge($enrollment, 500, 'Term one fees');
        $enrollment->forceFill(['school_id' => $destination->id])->save();

        $this->actingAs($guardian)
            ->get(route('portal.invoices.index', $enrollment))
            ->assertOk()
            ->assertSee('Owed at North Campus')
            ->assertSee(money_text(500.0));
    }

    public function test_a_student_can_open_their_own_attendance_screen(): void
    {
        $this->unauthorized_user();
        features()->enable(Feature::Portal);
        $enrollment = $this->enrollment();
        $this->assertNotNull($enrollment->user_id);
        $student = User::query()->findOrFail($enrollment->user_id);
        AttendanceRecord::create([
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'academic_year_id' => current_academic_year_id(),
            'academic_period_id' => current_academic_period_id(),
            'attended_on' => now()->subDay()->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);

        $this->actingAs($student)
            ->get(route('portal.attendance.show', $enrollment))
            ->assertOk()
            ->assertSee('Attendance rate')
            ->assertSee('100%')
            ->assertSee('1 day recorded')
            ->assertSee('Days in school')
            ->assertDontSee('your child')
            ->assertSee(route('portal.overview'), false);
    }

    public function test_the_attendance_screen_says_when_no_register_was_taken(): void
    {
        $this->unauthorized_user();
        features()->enable(Feature::Portal);
        $enrollment = $this->enrollment();
        $student = User::query()->findOrFail($enrollment->user_id);

        $this->actingAs($student)
            ->get(route('portal.attendance.show', $enrollment))
            ->assertOk()
            ->assertSee('No attendance recorded yet')
            ->assertDontSee('Attendance rate');
    }

    public function test_the_sidebar_lists_each_open_page_of_the_students_own_record(): void
    {
        $this->unauthorized_user();
        features()->enable(Feature::Portal, config: [PortalArea::Invoices->value => false]);
        $enrollment = $this->enrollment();
        $student = User::query()->findOrFail($enrollment->user_id);

        $this->actingAs($student)
            ->get(route('portal.attendance.show', $enrollment))
            ->assertOk()
            ->assertSee('My school')
            ->assertSee(route('portal.results.index', $enrollment), false)
            ->assertSee(route('portal.timetable.show', $enrollment), false)
            ->assertSee(route('portal.documents.index', $enrollment), false)
            ->assertDontSee(route('portal.invoices.index', $enrollment), false)
            ->assertDontSee('Everything of mine');
    }

    public function test_the_sidebar_follows_the_child_a_guardian_opened(): void
    {
        features()->enable(Feature::Portal);
        $first = $this->enrollment();
        $second = $this->enrollment();
        $guardian = $this->guardianOf($first);
        $guardian->parentRecord->students()->syncWithoutDetaching($second->user);
        $secondName = User::query()->findOrFail($second->user_id)->name;

        $this->actingAs($guardian)
            ->get(route('portal.results.index', $second))
            ->assertOk()
            ->assertSee($secondName)
            ->assertSee(route('portal.attendance.show', $second), false)
            ->assertDontSee(route('portal.attendance.show', $first), false)
            ->assertSee('Everything of mine');

        $this->actingAs($guardian)
            ->get(route('portal.overview'))
            ->assertOk()
            ->assertSee(route('portal.attendance.show', $second), false);
    }

    public function test_staff_without_an_enrollment_get_no_school_pages_in_the_sidebar(): void
    {
        features()->enable(Feature::Portal);
        $this->authorized_user(['read school']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('My school')
            ->assertDontSee('portal/enrollments/', false);
    }

    public function test_staff_who_are_also_guardians_see_a_childs_name_on_family_pages_but_not_in_the_sidebar(): void
    {
        features()->enable(Feature::Portal);
        $first = $this->enrollment();
        $second = $this->enrollment();
        $staff = $this->guardianOf($first);
        $staff->parentRecord->students()->syncWithoutDetaching($second->user);
        school_context()->set($this->workingSchool(), remember: false);
        $staff->assignRole(Role::Admin);
        $staff->assignRole(Role::Parent);

        $childNames = User::query()
            ->whereIn('id', [$first->user_id, $second->user_id])
            ->pluck('name')
            ->all();

        $this->actingAs($staff->fresh());

        /** @var list<array<string, mixed>> $menu */
        $menu = Livewire::test(Menu::class)->get('menu');
        $headers = collect($menu)->pluck('header')->filter()->values()->all();

        $this->assertContains('My school', $headers);
        foreach ($childNames as $childName) {
            $this->assertNotContains($childName, $headers);
        }

        $routes = collect($menu)->pluck('route')->filter()->values()->all();
        $this->assertContains('portal.attendance.show', $routes);
        $this->assertContains('portal.overview', $routes);

        $childName = (string) User::query()->findOrFail($first->user_id)->name;

        foreach ([
            route('portal.overview'),
            route('portal.attendance.show', $first),
            route('portal.requests.index', $first),
            route('portal.documents.index', $first),
            route('portal.timetable.show', $first),
            route('portal.results.index', $first),
            route('portal.programmes.index', $first),
            route('portal.invoices.index', $first),
            route('portal.calendar.index', $first),
        ] as $url) {
            $this->get($url)->assertOk()->assertSee($childName);
        }

        $this->get(route('portal.overview'))
            ->assertOk()
            ->assertSee($childNames)
            ->assertSee($first->admission_number);

        $this->get(route('portal.requests.index', $first))
            ->assertOk()
            ->assertSee("Send a message about {$childName}. The school will read and answer it.");
    }

    public function test_guardians_with_several_children_still_see_the_chosen_childs_name_in_the_sidebar(): void
    {
        features()->enable(Feature::Portal);
        $first = $this->enrollment();
        $second = $this->enrollment();
        $guardian = $this->guardianOf($first);
        $guardian->parentRecord->students()->syncWithoutDetaching($second->user);
        school_context()->set($this->workingSchool(), remember: false);
        $guardian->assignRole(Role::Parent);

        $this->actingAs($guardian->fresh());

        /** @var list<array<string, mixed>> $menu */
        $menu = Livewire::test(Menu::class)->get('menu');
        $headers = collect($menu)->pluck('header')->filter()->values()->all();

        $this->assertContains(User::query()->findOrFail($first->user_id)->name, $headers);
        $this->assertNotContains('My school', $headers);
    }

    public function test_only_a_published_timetable_reaches_the_family(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $draft = Timetable::factory()->create([
            'academic_cycle_section_id' => $enrollment->academic_cycle_section_id,
        ]);

        $summary = app(PortalSummary::class);

        $this->assertSame([], $summary->timetables($enrollment)->modelKeys());

        $draft->forceFill(['status' => TimetableStatus::Published, 'published_at' => now()])->save();

        $this->assertSame([$draft->id], $summary->timetables($enrollment)->modelKeys());
    }

    public function test_a_family_asks_the_school_for_something(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $guardian = $this->guardianOf($enrollment);

        $request = app(SubmitPortalRequest::class)->submit(
            $enrollment,
            'A copy of the result slip',
            PortalRequestType::Document,
            'For a visa application.',
            $guardian,
        );

        $this->assertSame(PortalRequestStatus::Submitted, $request->status);
        $this->assertSame($enrollment->school_id, $request->school_id);
        $this->assertSame($guardian->id, $request->requested_by);
    }

    public function test_a_stranger_cannot_ask_about_a_student(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $stranger = $this->memberOf($this->workingSchool());

        $this->expectException(InvalidValueException::class);

        app(SubmitPortalRequest::class)->submit($enrollment, 'A copy of the result slip', person: $stranger);
    }

    public function test_a_closed_requests_area_takes_no_requests(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        features()->enable(Feature::Portal, config: [PortalArea::Requests->value => false]);

        $this->expectException(InvalidValueException::class);

        app(SubmitPortalRequest::class)->submit($enrollment, 'A copy of the result slip', person: $enrollment->user);
    }

    public function test_the_school_answers_a_request(): void
    {
        $this->authorized_user(['answer portal request']);
        $staff = auth()->user();
        $enrollment = $this->enrollment();
        $action = app(SubmitPortalRequest::class);
        $request = $action->submit($enrollment, 'A copy of the result slip', person: $enrollment->user);

        $action->changeStatus($request, PortalRequestStatus::InReview, $staff);
        $action->answer($request, 'The slip is ready at the office.', $staff);

        $this->assertSame(PortalRequestStatus::Answered, $request->fresh()->status);
        $this->assertSame($staff->id, $request->fresh()->answered_by);
        $this->assertNotNull($request->fresh()->answered_at);
    }

    public function test_an_answered_request_is_finished(): void
    {
        $this->authorized_user(['answer portal request']);
        $enrollment = $this->enrollment();
        $action = app(SubmitPortalRequest::class);
        $request = $action->submit($enrollment, 'A copy of the result slip', person: $enrollment->user);
        $action->answer($request, 'The slip is ready at the office.');

        $this->expectException(InvalidValueException::class);

        $action->changeStatus($request, PortalRequestStatus::InReview);
    }

    public function test_an_answer_does_not_overwrite_a_request_taken_back_meanwhile(): void
    {
        $this->authorized_user(['answer portal request']);
        $enrollment = $this->enrollment();
        $action = app(SubmitPortalRequest::class);
        $request = $action->submit($enrollment, 'A copy of the result slip', person: $enrollment->user);
        $seenByStaff = $request->fresh();

        $action->withdraw($request, $enrollment->user);

        try {
            $action->answer($seenByStaff, 'The slip is ready at the office.');
            $this->fail('The answer overwrote a request the family took back.');
        } catch (InvalidValueException) {
            $this->assertSame(PortalRequestStatus::Cancelled, $request->fresh()->status);
            $this->assertNull($request->fresh()->response);
        }
    }

    public function test_a_family_never_answers_its_own_request(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $request = app(SubmitPortalRequest::class)->submit($enrollment, 'A copy of the result slip', person: $enrollment->user);

        $this->assertTrue(Gate::forUser($enrollment->user)->allows('view', $request));
        $this->assertFalse(Gate::forUser($enrollment->user)->allows('answer', $request));
    }

    public function test_another_school_never_reads_the_request(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $request = app(SubmitPortalRequest::class)->submit($enrollment, 'A copy of the result slip', person: $enrollment->user);

        $this->authorized_user(['read portal request', 'answer portal request'], School::factory()->create());

        $this->assertFalse(Gate::forUser(auth()->user())->allows('view', $request));
        $this->assertFalse(Gate::forUser(auth()->user())->allows('answer', $request));
    }

    public function test_the_school_reads_a_request_with_the_permission(): void
    {
        $this->unauthorized_user();
        $enrollment = $this->enrollment();
        $request = app(SubmitPortalRequest::class)->submit($enrollment, 'A copy of the result slip', person: $enrollment->user);

        $this->authorized_user(['read portal request']);

        $this->assertTrue(Gate::forUser(auth()->user())->allows('view', $request->fresh()));
        $this->assertSame(1, PortalRequest::inSchool()->open()->count());
    }

    /**
     * Make an enrollment in the working school.
     */
    private function enrollment(): StudentRecord
    {
        return StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
    }

    private function graduatedEnrollment(): StudentRecord
    {
        $school = $this->workingSchool();
        $enrollment = StudentRecord::factory()->create([
            'school_id' => $school->id,
            'status' => EnrollmentStatus::Graduated,
        ]);
        $user = $this->memberOf($school, $enrollment->user);
        $this->actingAs($user)->withSession([SchoolContext::SESSION_KEY => $school->id]);
        $this->assertTrue($user->hasRole(Role::Student));
        $this->assertTrue($user->studentRecord->isGraduated());

        return $enrollment;
    }

    /**
     * Make a guardian recorded against the student.
     */
    private function guardianOf(StudentRecord $enrollment): User
    {
        $guardian = $this->memberOf($this->workingSchool());
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        $guardian->refresh()->parentRecord->students()->syncWithoutDetaching($enrollment->user);

        return $guardian->fresh();
    }

    /**
     * Publish a result for one student in one exact offering.
     */
    private function publishedResult(StudentRecord $enrollment, Subject $subject, float $percentage, int $revision = 1): ResultSnapshot
    {
        $courseOffering = $this->courseOffering($subject, $enrollment->school_id);

        return ResultSnapshot::create([
            'school_id' => $enrollment->school_id,
            'student_record_id' => $enrollment->id,
            'course_offering_id' => $courseOffering->id,
            'revision' => $revision,
            'percentage' => $percentage,
            'payload' => ['percentage' => $percentage],
            'published_at' => now(),
        ]);
    }

    private function courseOffering(Subject $subject, int $schoolId): CourseOffering
    {
        return $this->courseOfferings[$subject->id] ??= CourseOffering::factory()->create([
            'school_id' => $schoolId,
            'subject_id' => $subject->id,
            'academic_year_id' => current_academic_year_id(),
            'academic_period_id' => current_academic_period_id(),
        ]);
    }
}
