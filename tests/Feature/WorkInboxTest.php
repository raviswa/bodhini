<?php

namespace Tests\Feature;

use App\Actions\Admissions\AdvanceAdmissionEnquiry;
use App\Actions\Admissions\RecordAdmissionEnquiry;
use App\Actions\Admissions\RecordAutom8AdmissionLead;
use App\Actions\Autom8\RecordAutom8HandoffRequest;
use App\Actions\Documents\ManageOfficialDocumentRequest;
use App\Actions\Inbox\NotifyWorkInbox;
use App\Actions\Portal\SubmitChildCorrectionRequest;
use App\Actions\Portal\SubmitPortalRequest;
use App\Actions\Staff\ManageStaffLeave;
use App\Enums\AdmissionEnquirySource;
use App\Enums\AdmissionEnquiryStatus;
use App\Enums\Feature;
use App\Enums\LeaveStatus;
use App\Enums\OfficialDocumentTemplate;
use App\Enums\PortalRequestStatus;
use App\Enums\StudentGuardianLeaveStatus;
use App\Enums\WhatsappHandoffStatus;
use App\Enums\WorkInboxKind;
use App\Livewire\Layouts\Menu;
use App\Livewire\Layouts\NotificationBell;
use App\Livewire\WorkInboxList;
use App\Livewire\WorkInboxSummary;
use App\Models\AdmissionEnquiry;
use App\Models\OfficialDocumentRequest;
use App\Models\Organization;
use App\Models\PortalRequest;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Models\WhatsappHandoffRequest;
use App\Notifications\GuardianLeaveRequestedNotification;
use App\Notifications\WorkInboxNotification;
use App\Services\Inbox\WorkInbox;
use App\Services\Inbox\WorkInboxNotifications;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class WorkInboxTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private const EVERYTHING = [
        'update student',
        'manage guardian leave',
        'read staff leave',
        'approve staff leave',
        'read portal request',
        'answer portal request',
        'manage whatsapp handoffs',
        'read admission enquiries',
        'manage admission enquiries',
    ];

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = $this->workingSchool();

        if ($this->school->organization_id === null) {
            $this->school->update(['organization_id' => Organization::factory()->create()->id]);
            $this->school->refresh();
        }

        school_context()->set($this->school, remember: false);
        features()->enable(Feature::StaffOperations);
    }

    public function test_every_kind_of_request_is_gathered_in_one_inbox(): void
    {
        Notification::fake();
        $enrollment = $this->enrollment();
        OfficialDocumentRequest::factory()->create(['student_record_id' => $enrollment->id]);
        $this->guardianLeave($enrollment);
        app(ManageStaffLeave::class)->request($this->profile(), '2027-02-01', '2027-02-02');
        $this->familyRequest($enrollment, 'Copy of the fee receipt');
        $this->handoff();
        $this->enquiry(['contact_name' => 'Meera Nair']);

        $office = $this->authorized_user(self::EVERYTHING);

        $this->assertSame([1, 1, 1, 1, 1, 1], array_values(app(WorkInbox::class)->counts(auth()->user())));

        $office->get(route('inbox.index'))
            ->assertOk()
            ->assertSeeLivewire(WorkInboxList::class)
            ->assertSee('6 requests waiting for you')
            ->assertSee('Copy of the fee receipt')
            ->assertSee('New admission enquiry from Meera Nair');

        Livewire::test(WorkInboxList::class)
            ->set('kind', WorkInboxKind::FamilyRequest->value)
            ->assertSee('Copy of the fee receipt')
            ->assertDontSee('New admission enquiry from Meera Nair');
    }

    public function test_a_request_leaves_the_inbox_once_it_is_done(): void
    {
        $handoff = $this->handoff();
        $this->authorized_user(['manage whatsapp handoffs']);

        $list = Livewire::test(WorkInboxList::class)->assertSee('Someone asked to talk to a person');

        $handoff->update(['status' => WhatsappHandoffStatus::Closed]);

        $list->set('kind', '')
            ->assertDontSee('Someone asked to talk to a person')
            ->assertSee('Nothing is waiting for you');
    }

    public function test_people_see_only_what_they_may_handle(): void
    {
        Notification::fake();
        $teacher = $this->staff(['take attendance']);
        $colleague = $this->staff(['take attendance']);
        $mine = $this->guardianLeave($this->enrollment(), $teacher);
        $this->guardianLeave($this->enrollment(), $colleague);
        $this->handoff();

        $inbox = app(WorkInbox::class);

        $this->assertSame(['guardian_leave' => 1], $inbox->counts($teacher));
        $this->assertSame('guardian_leave-'.$mine->id, $inbox->items($teacher)[0]['key']);

        $approver = $this->staff(['read staff leave', 'approve staff leave', 'read portal request', 'answer portal request']);
        app(ManageStaffLeave::class)->request($this->profile($approver), '2027-02-01', '2027-02-02');
        $this->familyRequest($this->enrollment(), 'My own question', $approver);

        $this->assertSame(['staff_leave' => 0, 'family_request' => 0], $inbox->counts($approver));

        features()->disable(Feature::StaffOperations);

        $this->assertSame(['family_request' => 0], $inbox->counts($approver));
    }

    public function test_requests_of_another_school_stay_out(): void
    {
        $other = School::factory()->create(['organization_id' => $this->school->organization_id]);
        $this->handoff($other);
        $this->enquiry(['school_id' => $other->id]);

        $this->assertSame(0, array_sum(app(WorkInbox::class)->counts($this->staff(self::EVERYTHING))));
    }

    public function test_somebody_who_handles_nothing_gets_no_inbox(): void
    {
        $this->handoff();
        $member = $this->unauthorized_user();

        $member->get(route('inbox.index'))->assertForbidden();
        Livewire::test(Menu::class)->assertDontSee(route('inbox.index'));
        Livewire::test(NotificationBell::class)->assertDontSee('notification-bell-panel');
        Livewire::test(WorkInboxSummary::class)->assertDontSee('Open inbox');
    }

    public function test_the_work_inbox_resolves_without_running_out_of_memory(): void
    {
        $this->assertInstanceOf(WorkInbox::class, app(WorkInbox::class));
        $this->assertInstanceOf(NotifyWorkInbox::class, app(NotifyWorkInbox::class));
        $this->assertInstanceOf(ManageOfficialDocumentRequest::class, app(ManageOfficialDocumentRequest::class));
    }

    public function test_the_sidebar_and_dashboard_count_what_is_waiting(): void
    {
        $this->handoff();
        $this->handoff();
        $office = $this->authorized_user(['manage whatsapp handoffs']);

        $entry = collect(Livewire::test(Menu::class)->get('menu'))->firstWhere('route', 'inbox.index');

        $this->assertTrue($entry['visible']);
        $this->assertSame(2, $entry['count']);

        $office->get(route('dashboard'))
            ->assertOk()
            ->assertSee('2 requests in your inbox')
            ->assertSeeLivewire(NotificationBell::class);
    }

    public function test_each_new_request_notifies_the_people_who_handle_it(): void
    {
        Notification::fake();
        $office = $this->staff(self::EVERYTHING);
        $enrollment = $this->enrollment();
        $guardian = $this->guardianOf($enrollment);

        app(ManageOfficialDocumentRequest::class)->requestForLearner($guardian, $enrollment, OfficialDocumentTemplate::BonafideCertificate);
        app(ManageStaffLeave::class)->request($this->profile(), '2027-02-01', '2027-02-02');
        app(SubmitPortalRequest::class)->submit($enrollment, 'A copy of the result slip', person: $guardian);
        app(SubmitChildCorrectionRequest::class)->submit($guardian, $enrollment, ['name' => 'Corrected Name']);
        $this->recordHandoff();
        $this->recordEnquiry();

        $kinds = [];
        Notification::assertSentTo($office, WorkInboxNotification::class, function (WorkInboxNotification $notification) use (&$kinds): bool {
            $kinds[] = $notification->kind->value;

            return true;
        });

        $this->assertSame(['document', 'staff_leave', 'family_request', 'family_request', 'whatsapp_handoff', 'admission_enquiry'], $kinds);
    }

    public function test_only_the_right_people_are_notified(): void
    {
        Notification::fake();
        $requester = $this->staff(['read admission enquiries', 'manage admission enquiries']);
        $colleague = $this->staff(['read admission enquiries', 'manage admission enquiries']);
        $reader = $this->staff(['read admission enquiries']);
        $suspended = $this->staff(['read admission enquiries', 'manage admission enquiries'], User::factory()->suspended()->create());
        $admin = $this->memberOf($this->school);
        $admin->assignRole('admin');

        $this->recordEnquiry($requester);

        Notification::assertSentTo($colleague, WorkInboxNotification::class, fn (WorkInboxNotification $notification, array $channels): bool => $channels === ['database', 'mail']);
        Notification::assertSentTo($admin, WorkInboxNotification::class);
        foreach ([$requester, $reader, $suspended] as $person) {
            Notification::assertNotSentTo($person, WorkInboxNotification::class);
        }
    }

    public function test_an_assigned_enquiry_notifies_only_its_assignee(): void
    {
        Notification::fake();
        $assignee = $this->staff(['read admission enquiries', 'manage admission enquiries']);
        $colleague = $this->staff(['read admission enquiries', 'manage admission enquiries']);

        $this->recordEnquiry(attributes: ['assigned_to' => $assignee->id]);

        Notification::assertSentTo($assignee, WorkInboxNotification::class);
        Notification::assertNotSentTo($colleague, WorkInboxNotification::class);
    }

    public function test_nobody_gets_the_same_email_twice(): void
    {
        Notification::fake();
        $this->school->update(['email' => 'office@example.test']);
        $shared = $this->staff(['update student'], User::factory()->create(['email' => 'office@example.test']));
        $noMail = $this->staff(['update student'], User::factory()->create(['email' => 'someone@school.invalid']));
        $enrollment = $this->enrollment();

        app(ManageOfficialDocumentRequest::class)->requestForLearner($this->guardianOf($enrollment), $enrollment, OfficialDocumentTemplate::BonafideCertificate);

        foreach ([$shared, $noMail] as $person) {
            Notification::assertSentTo($person, WorkInboxNotification::class, fn (WorkInboxNotification $notification, array $channels): bool => $channels === ['database']);
        }
    }

    public function test_the_email_names_nobody(): void
    {
        Notification::fake();
        $office = $this->staff(['read admission enquiries', 'manage admission enquiries']);
        $this->recordEnquiry();

        Notification::assertSentTo($office, WorkInboxNotification::class, function (WorkInboxNotification $notification) use ($office): bool {
            $mail = $notification->toMail($office);

            $this->assertStringNotContainsString('Meera Nair', $mail->subject.implode(' ', $mail->introLines));
            $this->assertSame(route('admissions.enquiries.index'), $mail->actionUrl);

            return true;
        });
    }

    public function test_notifying_from_outside_the_school_restores_the_context(): void
    {
        Notification::fake();
        $office = $this->staff(['manage whatsapp handoffs']);
        $other = School::factory()->create();
        school_context()->set($other, remember: false);

        $this->recordHandoff();

        Notification::assertSentTo($office, WorkInboxNotification::class);
        $this->assertSame($other->id, current_school_id());
    }

    public function test_a_rolled_back_or_failed_notification_is_harmless(): void
    {
        $office = $this->staff(['manage whatsapp handoffs']);
        $handoff = $this->handoff();

        try {
            DB::transaction(function () use ($handoff): void {
                app(NotifyWorkInbox::class)->notify($handoff);

                throw new RuntimeException('Rolled back.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Rolled back.', $exception->getMessage());
        }

        $this->assertSame(0, $office->notifications()->count());

        Event::listen(NotificationSending::class, function (): void {
            throw new RuntimeException('Mail is down.');
        });

        $recorded = $this->recordHandoff();

        $this->assertTrue($recorded->exists);
        $this->assertSame(0, $office->notifications()->count());
    }

    public function test_reopened_leave_and_new_leads_notify_again(): void
    {
        Notification::fake();
        $office = $this->staff(self::EVERYTHING);
        $leave = app(ManageStaffLeave::class);
        $request = $leave->request($this->profile(), '2027-02-01', '2027-02-02');
        $leave->changeStatus($leave->decline($request), LeaveStatus::Requested);

        Notification::assertSentToTimes($office, WorkInboxNotification::class, 2);

        $leads = app(RecordAutom8AdmissionLead::class);
        $leads->upsert($this->school, 'lead-1', ['contact_name' => 'Meera Nair', 'contact_phone' => '+919876543210']);
        $leads->upsert($this->school, 'lead-1', ['contact_name' => 'Meera Nair', 'contact_phone' => '+919876543210']);
        $leads->upsert($this->school, 'lead-tour', [
            'contact_name' => 'Asha Rao',
            'contact_phone' => '+919876500000',
            'intent' => 'tour',
            'visit_at' => '2026-12-20 10:30:00',
        ]);

        Notification::assertSentToTimes($office, WorkInboxNotification::class, 3);
    }

    public function test_a_public_application_waits_until_somebody_updates_it(): void
    {
        Notification::fake();
        $office = $this->staff(['read admission enquiries', 'manage admission enquiries']);
        $application = $this->recordEnquiry(attributes: [
            'source' => AdmissionEnquirySource::Website,
            'status' => AdmissionEnquiryStatus::Application,
        ]);

        Notification::assertSentTo($office, WorkInboxNotification::class);
        $this->assertSame(['admission_enquiry' => 1], app(WorkInbox::class)->counts($office));

        app(AdvanceAdmissionEnquiry::class)->advance($application, AdmissionEnquiryStatus::Application, ['notes' => 'Called the family.'], $office);

        $this->assertSame(['admission_enquiry' => 0], app(WorkInbox::class)->counts($office));
    }

    public function test_the_bell_opens_and_clears_notifications(): void
    {
        $office = $this->staff(['manage whatsapp handoffs']);
        $this->recordHandoff();
        $finished = $this->recordHandoff();
        $finished->update(['status' => WhatsappHandoffStatus::Closed]);
        $this->actingAsMemberOf($this->school, $office);

        $unread = app(WorkInboxNotifications::class)->unreadFor($office);
        $this->assertCount(1, $unread);

        Livewire::test(NotificationBell::class)
            ->assertSee('Notifications, 1 unread')
            ->call('openNotification', $unread[0]['id'])
            ->assertRedirect(route('whatsapp-handoffs.index'));

        $this->assertSame([], app(WorkInboxNotifications::class)->unreadFor($office));

        $this->recordHandoff();

        Livewire::test(NotificationBell::class)
            ->assertSee('Notifications, 1 unread')
            ->call('markAllRead')
            ->assertSee('No new notifications');
    }

    public function test_the_bell_includes_guardian_leave_and_ignores_other_peoples_notifications(): void
    {
        $office = $this->staff(['manage guardian leave', 'manage whatsapp handoffs']);
        $colleague = $this->staff(['manage whatsapp handoffs']);
        $leave = $this->guardianLeave($this->enrollment());
        $office->notify(new GuardianLeaveRequestedNotification($leave));
        $this->recordHandoff();

        $notifications = app(WorkInboxNotifications::class);

        $this->assertCount(2, $notifications->unreadFor($office));
        $this->assertNull($notifications->open($office, (string) $colleague->notifications()->value('id')));
        $this->assertCount(1, $notifications->unreadFor($colleague));

        $leave->update(['status' => StudentGuardianLeaveStatus::Rejected]);

        $this->assertCount(1, $notifications->unreadFor($office));
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function staff(array $permissions, ?User $user = null): User
    {
        $user = $this->memberOf($this->school, $user);
        $user->givePermissionTo($permissions);

        return $user->fresh();
    }

    private function enrollment(): StudentRecord
    {
        return StudentRecord::factory()->create(['school_id' => $this->school->id]);
    }

    private function guardianOf(StudentRecord $enrollment): User
    {
        $guardian = $this->memberOf($this->school);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id])->students()->attach($enrollment->user_id);

        return $guardian->fresh();
    }

    private function profile(?User $user = null): StaffProfile
    {
        return StaffProfile::factory()->create([
            'school_id' => $this->school->id,
            'user_id' => ($user ?? $this->memberOf($this->school))->id,
        ]);
    }

    private function guardianLeave(StudentRecord $enrollment, ?User $teacher = null): StudentGuardianLeaveRequest
    {
        return StudentGuardianLeaveRequest::factory()->create([
            'school_id' => $this->school->id,
            'student_record_id' => $enrollment->id,
            'assigned_teacher_id' => $teacher?->id,
        ]);
    }

    private function familyRequest(StudentRecord $enrollment, string $subject, ?User $requester = null): PortalRequest
    {
        return PortalRequest::create([
            'school_id' => $this->school->id,
            'student_record_id' => $enrollment->id,
            'requested_by' => $requester?->id ?? $enrollment->user_id,
            'status' => PortalRequestStatus::Submitted,
            'subject' => $subject,
        ]);
    }

    private function handoff(?School $school = null): WhatsappHandoffRequest
    {
        $school ??= $this->school;

        return WhatsappHandoffRequest::factory()->create([
            'school_id' => $school->id,
            'organization_id' => $school->organization_id,
        ]);
    }

    private function recordHandoff(): WhatsappHandoffRequest
    {
        return app(RecordAutom8HandoffRequest::class)->record(
            $this->school,
            $this->school->organization,
            (string) Str::ulid(),
            '+919800011122',
            'ask_for_person',
            null,
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function enquiry(array $attributes = []): AdmissionEnquiry
    {
        return AdmissionEnquiry::factory()->create([
            'school_id' => $this->school->id,
            'organization_id' => $this->school->organization_id,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function recordEnquiry(?User $actor = null, array $attributes = []): AdmissionEnquiry
    {
        return app(RecordAdmissionEnquiry::class)->create($this->school, [
            'contact_name' => 'Meera Nair',
            'contact_phone' => '+919876543210',
            ...$attributes,
        ], $actor);
    }
}
