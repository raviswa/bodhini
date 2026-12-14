<?php

namespace Tests\Feature;

use App\Actions\IdCard\IssueIdCredential;
use App\Actions\Scanner\RegisterScannerDevice;
use App\Enums\AttendanceEventType;
use App\Enums\Feature;
use App\Enums\IdCredentialSubjectType;
use App\Enums\ParticipationStatus;
use App\Enums\ProgramType;
use App\Enums\ScannerDeviceStatus;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\ProgramSession;
use App\Models\School;
use App\Models\StudentRecord;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class ScannerApiTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_staff_can_register_and_revoke_a_scanner_device(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $office = $this->authorized_user(['scan attendance', 'manage attendance settings']);

        $register = $office->postJson('/api/scanner/v1/devices', [
            'name' => 'Desk tablet',
            'device_uuid' => (string) Str::uuid(),
            'platform' => 'android',
        ]);

        $register->assertCreated();
        $token = $register->json('data.token');
        $this->assertNotEmpty($token);
        $deviceId = $register->json('data.id');

        $office->getJson('/api/scanner/v1/devices/me')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Desk tablet');

        $office->deleteJson('/api/scanner/v1/devices/'.$deviceId)
            ->assertOk();

        $this->assertDatabaseHas('scanner_devices', [
            'id' => $deviceId,
            'status' => ScannerDeviceStatus::Revoked->value,
        ]);

        $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => 'anything',
        ], ['Authorization' => 'Bearer '.$token])
            ->assertUnauthorized();
    }

    public function test_a_valid_scan_records_programme_attendance(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['scan attendance', 'issue id cards']);

        [$token, $credentialToken] = $this->deviceAndChildToken($school, auth()->user());

        $response = $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $credentialToken,
            'client_event_id' => (string) Str::uuid(),
        ], ['Authorization' => 'Bearer '.$token]);

        $response->assertOk()
            ->assertJsonPath('code', 'recorded')
            ->assertJsonPath('event_type', AttendanceEventType::CheckIn->value);

        $this->assertDatabaseCount('attendance_events', 1);
        $this->assertDatabaseCount('attendance_days', 1);
    }

    public function test_client_event_id_is_idempotent(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['scan attendance', 'issue id cards']);
        [$token, $credentialToken] = $this->deviceAndChildToken($school, auth()->user());
        $clientId = (string) Str::uuid();

        $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $credentialToken,
            'client_event_id' => $clientId,
        ], ['Authorization' => 'Bearer '.$token])->assertOk();

        $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $credentialToken,
            'client_event_id' => $clientId,
        ], ['Authorization' => 'Bearer '.$token])->assertOk();

        $this->assertDatabaseCount('attendance_events', 1);
    }

    public function test_a_card_from_another_campus_is_rejected_without_pii(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['scan attendance', 'issue id cards']);
        [$token] = $this->deviceAndChildToken($school, auth()->user());

        $other = School::factory()->create();
        $otherStudent = StudentRecord::factory()->create(['school_id' => $other->id]);
        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $otherStudent->id,
            $other,
            auth()->user(),
        );

        $response = $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $issued['token'],
            'client_event_id' => (string) Str::uuid(),
        ], ['Authorization' => 'Bearer '.$token]);

        $response->assertForbidden()
            ->assertJsonPath('code', 'wrong_campus')
            ->assertJsonMissing(['display_name' => $otherStudent->user->name]);
    }

    public function test_ambiguous_programme_returns_candidates(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['scan attendance', 'issue id cards']);
        $actor = auth()->user();

        $student = StudentRecord::factory()->create(['school_id' => $school->id]);
        $a = $this->program(ProgramType::Preschool, 'Core A');
        $b = $this->program(ProgramType::Enrichment, 'Club B');
        $this->participate($student, $a);
        $this->participate($student, $b);

        foreach ([$a, $b] as $program) {
            ProgramSession::query()->create([
                'school_id' => $school->id,
                'program_id' => $program->id,
                'weekday' => null,
                'starts_at' => '08:00:00',
                'ends_at' => '18:00:00',
                'is_active' => true,
            ]);
        }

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

        $response = $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $issued['token'],
            'client_event_id' => (string) Str::uuid(),
            'recorded_at' => Carbon::parse('today 10:00')->toIso8601String(),
        ], ['Authorization' => 'Bearer '.$registered['token']]);

        $response->assertStatus(409)
            ->assertJsonPath('code', 'ambiguous_programme')
            ->assertJsonCount(2, 'candidates');

        $this->assertDatabaseCount('attendance_events', 0);
    }

    public function test_debounce_returns_already_scanned(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['scan attendance', 'issue id cards']);
        [$token, $credentialToken] = $this->deviceAndChildToken($school, auth()->user());

        $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $credentialToken,
            'client_event_id' => (string) Str::uuid(),
        ], ['Authorization' => 'Bearer '.$token])->assertOk();

        // Explicit check_in while still within debounce of the first check_in.
        $explicit = $this->postJson('/api/scanner/v1/scans', [
            'credential_token' => $credentialToken,
            'client_event_id' => (string) Str::uuid(),
            'event_type' => AttendanceEventType::CheckIn->value,
        ], ['Authorization' => 'Bearer '.$token]);

        $explicit->assertOk()->assertJsonPath('code', 'already_scanned');
    }

    public function test_offline_sync_applies_scans_in_recorded_order(): void
    {
        features()->enable(Feature::Attendance);
        $school = $this->workingSchool();
        $this->authorized_user(['scan attendance', 'issue id cards']);
        [$token, $credentialToken] = $this->deviceAndChildToken($school, auth()->user());

        $response = $this->postJson('/api/scanner/v1/sync', [
            'scans' => [
                [
                    'credential_token' => $credentialToken,
                    'recorded_at' => Carbon::parse('today 11:00')->toIso8601String(),
                    'client_event_id' => (string) Str::uuid(),
                    'event_type' => AttendanceEventType::CheckOut->value,
                ],
                [
                    'credential_token' => $credentialToken,
                    'recorded_at' => Carbon::parse('today 09:00')->toIso8601String(),
                    'client_event_id' => (string) Str::uuid(),
                    'event_type' => AttendanceEventType::CheckIn->value,
                ],
            ],
        ], ['Authorization' => 'Bearer '.$token]);

        $response->assertOk()
            ->assertJsonPath('event_count', 2);

        $this->assertDatabaseCount('offline_scan_batches', 1);
        $this->assertDatabaseCount('attendance_events', 2);
    }

    public function test_scanner_devices_page_requires_scan_permission(): void
    {
        features()->enable(Feature::Attendance);
        $this->authorized_user([]);

        $this->get(route('scanner-devices.index'))->assertForbidden();
    }

    public function test_scanner_devices_page_renders_for_staff(): void
    {
        features()->enable(Feature::Attendance);
        $this->authorized_user(['scan attendance']);

        $this->get(route('scanner-devices.index'))
            ->assertOk()
            ->assertSee('Scanner devices');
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

        app(\App\Actions\Cohort\SaveProgramBatch::class)->ensureDefault(
            $program,
            auth()->user() ?? \App\Models\User::factory()->create(),
        );

        return $program->fresh(['batches']) ?? $program;
    }

    private function participate(StudentRecord $student, Program $program): ProgramParticipation
    {
        $batch = $program->batches()->first()
            ?? app(\App\Actions\Cohort\SaveProgramBatch::class)->ensureDefault(
                $program,
                auth()->user() ?? \App\Models\User::factory()->create(),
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
