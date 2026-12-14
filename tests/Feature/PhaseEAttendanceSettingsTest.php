<?php

namespace Tests\Feature;

use App\Actions\Attendance\SaveAttendanceSetting;
use App\Actions\Cohort\SaveProgramBatch;
use App\Actions\IdCard\IssueIdCredential;
use App\Actions\Scanner\RegisterScannerDevice;
use App\Enums\AttendanceEventType;
use App\Enums\Feature;
use App\Enums\IdCredentialSubjectType;
use App\Enums\ParticipationStatus;
use App\Enums\PickupVerificationMode;
use App\Enums\ProgramType;
use App\Livewire\AttendanceSettingsForm;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StudentRecord;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PhaseEAttendanceSettingsTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_campus_attendance_settings_form_persists(): void
    {
        features()->enable(Feature::Attendance);
        $this->authorized_user(['manage attendance settings', 'scan attendance']);

        Livewire::test(AttendanceSettingsForm::class)
            ->set('pickupVerification', PickupVerificationMode::Warn->value)
            ->set('debounceSeconds', 45)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('attendance_settings', [
            'school_id' => $this->workingSchool()->id,
            'program_id' => null,
            'pickup_verification' => PickupVerificationMode::Warn->value,
            'debounce_seconds' => 45,
        ]);
    }

    public function test_checkout_scan_is_blocked_when_pickup_verification_requires_people(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['scan attendance', 'issue id cards', 'manage attendance settings']);
        $actor = auth()->user();

        app(SaveAttendanceSetting::class)->saveCampusDefault($school, [
            'mode' => 'in_out',
            'pickup_verification' => PickupVerificationMode::Block->value,
        ], $actor);

        [$token, $credentialToken] = $this->deviceAndChildToken($school, $actor);

        $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $credentialToken,
            'client_event_id' => (string) Str::uuid(),
            'event_type' => AttendanceEventType::CheckIn->value,
            'recorded_at' => Carbon::parse('today 09:00')->toIso8601String(),
        ], ['Authorization' => 'Bearer '.$token])->assertOk();

        $checkout = $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $credentialToken,
            'client_event_id' => (string) Str::uuid(),
            'event_type' => AttendanceEventType::CheckOut->value,
            'recorded_at' => Carbon::parse('today 15:00')->toIso8601String(),
        ], ['Authorization' => 'Bearer '.$token]);

        $checkout->assertStatus(422)
            ->assertJsonPath('code', 'pickup_not_configured');
    }

    public function test_birthday_reminder_command_publishes_staff_notice(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['manage attendance settings']);

        $birthday = now()->startOfDay();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $student->user->update(['birthday' => $birthday->copy()->subYears(5)->toDateString()]);

        $this->participate($student, $this->program(ProgramType::Preschool, 'Core'));

        $this->artisan('skuul:send-birthday-reminders', ['--date' => $birthday->toDateString()])
            ->assertSuccessful();

        $this->assertDatabaseHas('notices', [
            'school_id' => $school->id,
            'title' => "Today's birthdays",
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function deviceAndChildToken(School $school, $actor): array
    {
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $program = $this->program(ProgramType::Preschool, 'Morning Care');
        $this->participate($student, $program);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            $actor,
        );

        $registered = app(RegisterScannerDevice::class)->register($school, $actor, [
            'name' => 'Gate',
            'device_uuid' => (string) Str::uuid(),
        ], $actor);

        return [$registered['token'], $issued['token']];
    }

    private function program(ProgramType $type, string $name): Program
    {
        $program = Program::query()->create([
            'school_id' => $this->workingSchool()->id,
            'name' => $name,
            'type' => $type,
            'is_active' => true,
        ]);

        app(SaveProgramBatch::class)->ensureDefault(
            $program,
            auth()->user(),
        );

        return $program->fresh(['batches']) ?? $program;
    }

    private function participate(StudentRecord $student, Program $program): ProgramParticipation
    {
        $batch = $program->batches()->first()
            ?? app(SaveProgramBatch::class)->ensureDefault(
                $program,
                auth()->user(),
            );

        return ProgramParticipation::query()->create([
            'school_id' => $student->school_id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'student_record_id' => $student->id,
            'status' => ParticipationStatus::Active,
        ]);
    }
}
