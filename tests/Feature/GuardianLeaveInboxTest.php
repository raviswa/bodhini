<?php

namespace Tests\Feature;

use App\Actions\Autom8\DecideStudentGuardianLeaveRequest;
use App\Enums\AuditAction;
use App\Enums\StudentGuardianLeaveStatus;
use App\Exceptions\InvalidValueException;
use App\Livewire\GuardianLeaveInbox;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\AuditEvent;
use App\Models\StudentGuardianLeaveRequest;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GuardianLeaveInboxTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function pendingLeave(): StudentGuardianLeaveRequest
    {
        $school = $this->workingSchool();
        school_context()->set($school, remember: false);

        return StudentGuardianLeaveRequest::factory()->create(['school_id' => $school->id]);
    }

    public function test_confirming_a_leave_note_only_changes_its_status(): void
    {
        $leave = $this->pendingLeave();
        $this->authorized_user(['manage guardian leave']);
        $staff = auth()->user();

        $decided = app(DecideStudentGuardianLeaveRequest::class)->confirm($leave, $staff);

        $this->assertSame(StudentGuardianLeaveStatus::Confirmed, $decided->status);
        $this->assertDatabaseHas('student_guardian_leave_requests', [
            'id' => $leave->id,
            'status' => StudentGuardianLeaveStatus::Confirmed->value,
        ]);
        $this->assertSame(0, AttendanceEvent::query()->count());
        $this->assertSame(0, AttendanceRecord::query()->count());
        $this->assertSame(1, AuditEvent::query()->where('action', AuditAction::GuardianLeaveDecided)->count());
    }

    public function test_rejecting_a_leave_note_never_writes_attendance(): void
    {
        $leave = $this->pendingLeave();

        $decided = app(DecideStudentGuardianLeaveRequest::class)->reject($leave);

        $this->assertSame(StudentGuardianLeaveStatus::Rejected, $decided->status);
        $this->assertSame(0, AttendanceEvent::query()->count());
        $this->assertSame(0, AttendanceRecord::query()->count());
    }

    public function test_an_answered_leave_note_cannot_be_answered_again(): void
    {
        $leave = $this->pendingLeave();
        app(DecideStudentGuardianLeaveRequest::class)->confirm($leave);

        $this->expectException(InvalidValueException::class);

        app(DecideStudentGuardianLeaveRequest::class)->reject($leave->refresh());
    }

    public function test_page_requires_the_permission(): void
    {
        $this->authorized_user([]);

        $this->get(route('guardian-leave.index'))->assertForbidden();
    }

    public function test_staff_with_permission_can_confirm_from_the_inbox(): void
    {
        $leave = $this->pendingLeave();
        $this->authorized_user(['manage guardian leave']);

        $this->get(route('guardian-leave.index'))->assertOk()->assertSee('Waiting for an answer');

        Livewire::test(GuardianLeaveInbox::class)
            ->call('confirmLeave', $leave->id)
            ->assertHasNoErrors();

        $this->assertSame(StudentGuardianLeaveStatus::Confirmed, $leave->refresh()->status);
        $this->assertSame(0, AttendanceEvent::query()->count());
    }

    public function test_staff_cannot_answer_another_schools_leave_note(): void
    {
        $other = StudentGuardianLeaveRequest::factory()->create();
        $this->authorized_user(['manage guardian leave'], $this->workingSchool());

        $this->assertNotSame(current_school_id(), $other->school_id);

        Livewire::test(GuardianLeaveInbox::class)
            ->call('confirmLeave', $other->id)
            ->assertNotFound();

        $this->assertSame(StudentGuardianLeaveStatus::Pending, $other->refresh()->status);
    }

    public function test_inbox_is_closed_without_the_permission(): void
    {
        $this->authorized_user([]);

        Livewire::test(GuardianLeaveInbox::class)->assertForbidden();
    }
}
