<?php

namespace Tests\Feature;

use App\Actions\Attendance\RecordProgramAttendance;
use App\Actions\Attendance\SaveAttendanceSetting;
use App\Actions\Cohort\SaveProgramBatch;
use App\Actions\IdCard\IssueIdCredential;
use App\Actions\Identity\SaveAuthorisedPickup;
use App\Actions\Scanner\RegisterScannerDevice;
use App\Enums\AttendanceEventType;
use App\Enums\Feature;
use App\Enums\IdCredentialSubjectType;
use App\Enums\ParticipationStatus;
use App\Enums\PickupVerificationMode;
use App\Enums\ProgramType;
use App\Models\AcademicYear;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\School;
use App\Models\StudentRecord;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseETailTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_checkout_requires_pickup_qr_when_pickup_people_exist(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        current_academic_year() ?? AcademicYear::factory()->create(['school_id' => $school->id]);
        $this->authorized_user(['scan attendance', 'issue id cards', 'manage attendance settings']);
        $actor = auth()->user();

        app(SaveAttendanceSetting::class)->saveCampusDefault($school, [
            'mode' => 'in_out',
            'pickup_verification' => PickupVerificationMode::Block->value,
        ], $actor);

        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $program = Program::query()->create([
            'school_id' => $school->id,
            'name' => 'Care',
            'type' => ProgramType::Preschool,
            'is_active' => true,
        ]);
        $batch = app(SaveProgramBatch::class)->ensureDefault($program, $actor);
        ProgramParticipation::query()->create([
            'school_id' => $school->id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'student_record_id' => $student->id,
            'status' => ParticipationStatus::Active,
        ]);

        app(SaveAuthorisedPickup::class)->create($student, [
            'name' => 'Aunt',
            'phone' => '9000000001',
        ], $actor);

        [$deviceToken, $childToken] = $this->tokensFor($school, $student, $actor);

        $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $childToken,
            'client_event_id' => (string) Str::uuid(),
            'event_type' => AttendanceEventType::CheckIn->value,
            'recorded_at' => Carbon::parse('today 09:00')->toIso8601String(),
        ], ['Authorization' => 'Bearer '.$deviceToken])->assertOk();

        $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $childToken,
            'client_event_id' => (string) Str::uuid(),
            'event_type' => AttendanceEventType::CheckOut->value,
            'recorded_at' => Carbon::parse('today 15:00')->toIso8601String(),
        ], ['Authorization' => 'Bearer '.$deviceToken])
            ->assertStatus(422)
            ->assertJsonPath('code', 'pickup_scan_required');
    }

    public function test_programme_attendance_mirrors_legacy_register_key(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        current_academic_year() ?? AcademicYear::factory()->create(['school_id' => $school->id]);
        $this->authorized_user(['read attendance', 'read program']);

        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $program = Program::factory()->create(['school_id' => $school->id, 'type' => ProgramType::Preschool]);
        $batch = app(SaveProgramBatch::class)->ensureDefault($program, auth()->user());
        ProgramParticipation::query()->create([
            'school_id' => $school->id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'student_record_id' => $student->id,
            'status' => ParticipationStatus::Active,
        ]);

        app(RecordProgramAttendance::class)->record(
            $student,
            $school,
            AttendanceEventType::CheckIn,
            $program->id,
            Carbon::parse('today 09:00'),
        );

        $this->assertDatabaseHas('attendance_records', [
            'student_record_id' => $student->id,
            'register_key' => 'program:'.$program->id,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function tokensFor(School $school, StudentRecord $student, $actor): array
    {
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
}
