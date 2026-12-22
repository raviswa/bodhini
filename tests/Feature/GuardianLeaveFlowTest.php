<?php

namespace Tests\Feature;

use App\Actions\Autom8\DecideStudentGuardianLeaveRequest;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\ParentApi\RecordParentLeaveRequest;
use App\Enums\AttendanceStatus;
use App\Enums\StudentGuardianLeaveStatus;
use App\Livewire\GuardianLeaveInbox;
use App\Models\AcademicCycleSection;
use App\Models\AttendanceRecord;
use App\Models\StudentGuardianLeaveRequest;
use App\Models\StudentRecord;
use App\Models\User;
use App\Notifications\GuardianLeaveRequestedNotification;
use App\Services\ParentApi\ResolveGuardianLeaveTeacher;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class GuardianLeaveFlowTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: StudentRecord, 2: User}
     */
    private function familyWithClassTeacher(): array
    {
        $school = $this->workingSchool();
        $teacher = $this->memberOf($school);
        $teacher->assignRole('teacher');
        $teacher->givePermissionTo('take attendance');

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        AcademicCycleSection::query()
            ->whereKey($enrollment->academic_cycle_section_id)
            ->update(['homeroom_teacher_id' => $teacher->id]);

        $guardian = User::factory()->create(['phone' => '+919800011122']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        return [$guardian, $enrollment->fresh(), $teacher];
    }

    public function test_parent_can_file_a_multi_day_absence_from_the_family_api(): void
    {
        Notification::fake();
        [$guardian, $enrollment, $teacher] = $this->familyWithClassTeacher();
        Sanctum::actingAs($guardian, ['parent-api']);

        $from = now()->toDateString();
        $until = now()->addDays(2)->toDateString();

        $this->postJson('/api/v1/children/'.$enrollment->id.'/leave', [
            'leave_from' => $from,
            'leave_until' => $until,
            'note' => 'Family wedding',
        ])->assertCreated()
            ->assertJsonPath('leave_date', $from)
            ->assertJsonPath('leave_until', $until)
            ->assertJsonPath('status', 'pending');

        $this->assertDatabaseHas('student_guardian_leave_requests', [
            'student_record_id' => $enrollment->id,
            'assigned_teacher_id' => $teacher->id,
            'leave_until' => $until,
        ]);

        Notification::assertSentTo($teacher, GuardianLeaveRequestedNotification::class);
    }

    public function test_parent_attendance_page_lists_days_and_requests(): void
    {
        [$guardian, $enrollment] = $this->familyWithClassTeacher();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/children/'.$enrollment->id.'/leave', [
            'leave_from' => now()->addDay()->toDateString(),
            'leave_until' => now()->addDays(2)->toDateString(),
            'note' => 'Travel',
        ])->assertCreated();

        $this->getJson('/api/v1/children/'.$enrollment->id.'/attendance?from='.now()->toDateString().'&to='.now()->addDays(3)->toDateString())
            ->assertOk()
            ->assertJsonPath('leave_requests.0.status', 'pending')
            ->assertJsonFragment(['leave_status' => 'pending']);

        $this->getJson('/api/v1/children/'.$enrollment->id.'/leave')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.leave_until', now()->addDays(2)->toDateString());
    }

    public function test_a_rejected_request_does_not_hide_a_later_pending_day(): void
    {
        [$guardian, $enrollment] = $this->familyWithClassTeacher();
        $day = now()->addDays(3)->toDateString();

        $rejected = app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, $day, 'First note');
        app(DecideStudentGuardianLeaveRequest::class)->reject($rejected);

        app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, $day, 'Second note');

        Sanctum::actingAs($guardian, ['parent-api']);

        $days = $this->getJson('/api/v1/children/'.$enrollment->id.'/attendance?from='.$day.'&to='.$day)
            ->assertOk()
            ->json('days');

        $this->assertSame('pending', $days[0]['leave_status'] ?? null);
        $this->assertSame('pending_leave', $days[0]['status'] ?? null);
    }

    public function test_class_teacher_accept_writes_today_on_the_register(): void
    {
        [$guardian, $enrollment, $teacher] = $this->familyWithClassTeacher();

        $leave = app(RecordParentLeaveRequest::class)->record(
            $guardian,
            $enrollment,
            now()->toDateString(),
            'Fever',
            now()->addDay()->toDateString(),
        );

        $this->authorized_user(['take attendance']);
        auth()->user()->assignRole('teacher');

        $decided = app(DecideStudentGuardianLeaveRequest::class)->confirm($leave, $teacher);

        $this->assertSame(StudentGuardianLeaveStatus::Confirmed, $decided->status);
        $this->assertSame(now()->toDateString(), $decided->register_applied_through?->toDateString());

        $record = AttendanceRecord::query()
            ->where('student_record_id', $enrollment->id)
            ->whereDate('attended_on', now()->toDateString())
            ->where('register_key', 'daily')
            ->first();

        $this->assertNotNull($record);
        $this->assertSame(AttendanceStatus::Excused, $record->status);
        $this->assertSame('guardian_leave', $record->source);

        $this->assertNull(
            AttendanceRecord::query()
                ->where('student_record_id', $enrollment->id)
                ->whereDate('attended_on', now()->addDay()->toDateString())
                ->first()
        );
    }

    public function test_the_nightly_job_writes_the_next_confirmed_day(): void
    {
        [$guardian, $enrollment, $teacher] = $this->familyWithClassTeacher();

        $leave = app(RecordParentLeaveRequest::class)->record(
            $guardian,
            $enrollment,
            now()->toDateString(),
            'Fever',
            now()->addDay()->toDateString(),
        );

        app(DecideStudentGuardianLeaveRequest::class)->confirm($leave, $teacher);

        Carbon::setTestNow(now()->addDay()->startOfDay());

        try {
            $this->artisan('guardian-leave:apply-confirmed')->assertSuccessful();
        } finally {
            Carbon::setTestNow();
        }

        $record = AttendanceRecord::query()
            ->where('student_record_id', $enrollment->id)
            ->whereDate('attended_on', now()->addDay()->toDateString())
            ->where('register_key', 'daily')
            ->first();

        $this->assertNotNull($record);
        $this->assertSame(AttendanceStatus::Excused, $record->status);
        $this->assertSame(now()->addDay()->toDateString(), $leave->refresh()->register_applied_through?->toDateString());
    }

    public function test_rejecting_leave_does_not_write_the_register(): void
    {
        [$guardian, $enrollment] = $this->familyWithClassTeacher();
        $leave = app(RecordParentLeaveRequest::class)->record(
            $guardian,
            $enrollment,
            now()->toDateString(),
            'Fever',
        );

        app(DecideStudentGuardianLeaveRequest::class)->reject($leave);

        $this->assertSame(0, AttendanceRecord::query()->where('student_record_id', $enrollment->id)->count());
    }

    public function test_assigned_teacher_can_open_the_inbox_and_accept(): void
    {
        [$guardian, $enrollment, $teacher] = $this->familyWithClassTeacher();
        app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, now()->addDay()->toDateString(), 'Trip');

        $this->actingAs($teacher)->withSession(['active_school_id' => $enrollment->school_id]);
        school_context()->set($enrollment->school, remember: false);

        $this->get(route('guardian-leave.index'))->assertOk()->assertSee('Waiting for an answer');

        $leave = StudentGuardianLeaveRequest::query()->where('student_record_id', $enrollment->id)->firstOrFail();

        Livewire::test(GuardianLeaveInbox::class)
            ->call('confirmLeave', $leave->id)
            ->assertHasNoErrors();

        $this->assertSame(StudentGuardianLeaveStatus::Confirmed, $leave->refresh()->status);
    }

    public function test_another_teacher_cannot_answer_someone_elses_class(): void
    {
        [$guardian, $enrollment] = $this->familyWithClassTeacher();
        $leave = app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, now()->addDay()->toDateString(), 'Trip');

        $other = $this->memberOf($enrollment->school);
        $other->assignRole('teacher');
        $other->givePermissionTo('take attendance');

        $this->actingAs($other)->withSession(['active_school_id' => $enrollment->school_id]);
        school_context()->set($enrollment->school, remember: false);

        Livewire::test(GuardianLeaveInbox::class)
            ->call('confirmLeave', $leave->id)
            ->assertForbidden();

        $this->assertSame(StudentGuardianLeaveStatus::Pending, $leave->refresh()->status);
    }

    public function test_resolver_prefers_the_homeroom_teacher(): void
    {
        [, $enrollment, $teacher] = $this->familyWithClassTeacher();

        $resolved = app(ResolveGuardianLeaveTeacher::class)->forEnrollment($enrollment);

        $this->assertSame($teacher->id, $resolved?->id);
    }
}
