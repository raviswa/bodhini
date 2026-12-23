<?php

namespace Tests\Feature;

use App\Actions\Attendance\RecordProgramAttendance;
use App\Actions\Autom8\DecideStudentGuardianLeaveRequest;
use App\Actions\Cohort\SaveProgramBatch;
use App\Actions\Discipline\ReportIncident;
use App\Actions\Discipline\ReviewIncidentParentNote;
use App\Actions\Finance\ChargeProgramFee;
use App\Actions\Finance\SaveProgramFeeTemplate;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\ParentApi\RecordParentLeaveRequest;
use App\Actions\Portal\SubmitPortalRequest;
use App\Enums\AttendanceEventType;
use App\Enums\Feature;
use App\Enums\IncidentCategory;
use App\Enums\IncidentParticipantRole;
use App\Enums\ParticipationStatus;
use App\Enums\PortalRequestStatus;
use App\Enums\ProgramFeeKind;
use App\Enums\ProgramType;
use App\Exceptions\InvalidValueException;
use App\Livewire\ShowIncident;
use App\Models\Autom8OutboxEvent;
use App\Models\Program;
use App\Models\ProgramParticipation;
use App\Models\ProgramSession;
use App\Models\School;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\Autom8PartnerRequestSigner;
use App\Traits\FeatureTestTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class ParentWhatsappAlertsTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'autom8.verify_public_keys' => [
                'bodhini-contract-fixture-1' => 'a4c0c6f1b0cf5551fa3be106f8fde28bd4179361ddb10744f76cf77ef66f1ee9',
            ],
            'autom8.partner_key_id' => 'bodhini-contract-fixture-1',
            'autom8.partner_private_key_seed_hex' => '5f9d0afb731429c1495b480b04e425a6ab35d03f5e545c90ed53f59e23a2bebf',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_check_in_and_check_out_tell_the_guardian(): void
    {
        [$school, $channel, , $enrollment] = $this->family();
        $program = $this->preschool($school);
        $this->participate($enrollment, $program);

        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::CheckIn, $program->id, Carbon::parse('2026-12-23 08:30:00'));
        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::CheckOut, $program->id, Carbon::parse('2026-12-23 12:30:00'));

        $this->assertSame(1, $this->outbox($channel, 'attendance_checked_in')->count());
        $this->assertSame(1, $this->outbox($channel, 'attendance_checked_out')->count());
        $this->assertSame('8:30 AM', $this->variables($this->outbox($channel, 'attendance_checked_in')->firstOrFail())['time']);
        $this->assertSame('12:30 PM', $this->variables($this->outbox($channel, 'attendance_checked_out')->firstOrFail())['time']);
    }

    public function test_marking_a_child_absent_sends_one_absent_alert(): void
    {
        [$school, $channel, , $enrollment] = $this->family();
        $program = $this->preschool($school);
        $this->participate($enrollment, $program);

        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::MarkAbsent, $program->id, now());

        $alert = $this->outbox($channel, 'student_absent_alert')->first();
        $this->assertNotNull($alert);
        $this->assertSame('23 Dec 2026', $this->variables($alert)['date']);
        $this->assertSame(1, $this->outbox($channel, 'student_absent_alert')->count());
    }

    public function test_the_cutoff_marks_unmarked_children_absent_and_alerts_guardians(): void
    {
        [$school, $channel, , $enrollment] = $this->family();
        $program = $this->preschool($school);
        $this->participate($enrollment, $program);
        ProgramSession::query()->create([
            'school_id' => $school->id,
            'program_id' => $program->id,
            'weekday' => null,
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'is_active' => true,
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-23 08:30:00'));
        $this->artisan('attendance:send-absent-alerts', ['--school' => $school->id])->assertSuccessful();
        $this->assertSame(0, $this->outbox($channel, 'student_absent_alert')->count());

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:15:00'));
        $this->artisan('attendance:send-absent-alerts', ['--school' => $school->id])->assertSuccessful();
        $this->assertSame(1, $this->outbox($channel, 'student_absent_alert')->count());

        $this->artisan('attendance:send-absent-alerts', ['--school' => $school->id])->assertSuccessful();
        $this->assertSame(1, $this->outbox($channel, 'student_absent_alert')->count());
    }

    public function test_the_cutoff_does_not_mark_a_checked_in_child_absent(): void
    {
        [$school, $channel, , $enrollment] = $this->family();
        $program = $this->preschool($school);
        $this->participate($enrollment, $program);
        ProgramSession::query()->create([
            'school_id' => $school->id,
            'program_id' => $program->id,
            'weekday' => null,
            'starts_at' => '08:00:00',
            'ends_at' => '12:00:00',
            'is_active' => true,
        ]);

        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::CheckIn, $program->id, Carbon::parse('2026-12-23 08:10:00'));

        Carbon::setTestNow(Carbon::parse('2026-12-23 09:15:00'));
        $this->artisan('attendance:send-absent-alerts', ['--school' => $school->id])->assertSuccessful();

        $this->assertSame(0, $this->outbox($channel, 'student_absent_alert')->count());
    }

    public function test_accepted_and_declined_leave_tell_the_guardian(): void
    {
        [, $channel, $guardian, $enrollment] = $this->family();
        $teacher = $this->memberOf($this->workingSchool());
        $teacher->assignRole('teacher');
        $teacher->givePermissionTo('take attendance');

        $accepted = app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, '2026-12-24', 'Family trip');
        app(DecideStudentGuardianLeaveRequest::class)->confirm($accepted, $teacher);

        $declined = app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, '2026-12-28', 'Visit');
        app(DecideStudentGuardianLeaveRequest::class)->reject($declined, $teacher);

        $decisions = $this->outbox($channel, 'leave_decision')->orderBy('id')->get()
            ->map(fn (Autom8OutboxEvent $event): string => $this->variables($event)['decision'])
            ->all();

        $this->assertSame(['accepted', 'declined'], $decisions);
        $this->assertSame(0, $this->outbox($channel, 'student_absent_alert')->count());
    }

    public function test_a_reviewed_injury_note_is_sent_and_safeguarding_stays_staff_only(): void
    {
        [, $channel, $guardian, $enrollment] = $this->family();
        $this->authorized_user(['read incident', 'create incident', 'update incident', 'read safeguarding case']);
        $staff = auth()->user();

        $injury = app(ReportIncident::class)->report(
            summary: 'Scraped knee',
            category: IncidentCategory::Injury,
            description: 'Staff-only detail about the fall.',
            participants: [['enrollment' => $enrollment, 'role' => IncidentParticipantRole::Subject]],
            reporter: $staff,
        );

        app(ReviewIncidentParentNote::class)->draft($injury, 'A scraped knee. We cleaned it.', $staff);
        $this->assertSame(0, $this->outbox($channel, 'injury_parent_note')->count());

        Sanctum::actingAs($guardian, ['parent-api']);
        $this->getJson('/api/v1/children/'.$enrollment->id.'/injury-notes')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($staff);
        Livewire::test(ShowIncident::class, ['incident' => $injury->fresh()])
            ->assertSee('Note for parents')
            ->set('parentNote', 'A scraped knee. We cleaned it.')
            ->call('sendParentNote')
            ->assertHasNoErrors()
            ->assertSee('Reviewed by');

        $sent = $this->outbox($channel, 'injury_parent_note')->first();
        $this->assertNotNull($sent);
        $this->assertSame('A scraped knee. We cleaned it.', $this->variables($sent)['parent_note']);
        $this->assertArrayNotHasKey('description', $this->variables($sent));

        $safeguarding = app(ReportIncident::class)->report(
            summary: 'A concern about a child',
            category: IncidentCategory::Safeguarding,
            participants: [['enrollment' => $enrollment, 'role' => IncidentParticipantRole::Subject]],
            reporter: $staff,
        );

        try {
            app(ReviewIncidentParentNote::class)->review($safeguarding, 'Do not share this.', $staff);
            $this->fail('A safeguarding case accepted a parent note.');
        } catch (InvalidValueException $exception) {
            $this->assertSame('Only an injury case can have a note for parents.', $exception->getMessage());
        }

        $safeguarding->forceFill([
            'parent_note' => 'Should stay private.',
            'parent_note_reviewed_at' => now(),
        ])->save();

        Sanctum::actingAs($guardian, ['parent-api']);
        $notes = $this->getJson('/api/v1/children/'.$enrollment->id.'/injury-notes')
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $notes);
        $this->assertSame('A scraped knee. We cleaned it.', $notes[0]['parent_note']);
        $this->assertSame(1, $this->outbox($channel, 'injury_parent_note')->count());
    }

    public function test_an_extended_hours_charge_tells_the_guardian(): void
    {
        [$school, $channel, , $enrollment] = $this->family();
        $this->authorized_user(['manage programme fee template', 'read programme fee ledger']);
        $program = $this->preschool($school);
        $participation = $this->participate($enrollment, $program);

        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::CheckIn, $program->id, Carbon::parse('2026-12-23 08:00:00'), actor: auth()->user());
        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::CheckOut, $program->id, Carbon::parse('2026-12-23 17:00:00'), actor: auth()->user());

        $template = app(SaveProgramFeeTemplate::class)->create($program, [
            'name' => 'Extended hours',
            'fee_kind' => ProgramFeeKind::HourlyExtended,
            'hourly_rate_paise' => 6_000,
            'included_minutes_per_day' => 480,
            'grace_minutes' => 0,
        ], auth()->user());

        $entry = app(ChargeProgramFee::class)->charge($participation, $template, Carbon::parse('2026-12-23'), auth()->user());

        $this->assertNotNull($entry);
        $charge = $this->outbox($channel, 'extended_hours_charged')->first();
        $this->assertNotNull($charge);
        $this->assertSame(number_format($entry->amount_paise / 100, 2, '.', ''), $this->variables($charge)['amount']);
        $this->assertSame('23 Dec 2026', $this->variables($charge)['date']);
    }

    public function test_a_fixed_fee_does_not_send_an_extended_hours_charge(): void
    {
        [$school, $channel, , $enrollment] = $this->family();
        $this->authorized_user(['manage programme fee template', 'read programme fee ledger']);
        $program = $this->preschool($school);
        $participation = $this->participate($enrollment, $program);

        $template = app(SaveProgramFeeTemplate::class)->create($program, [
            'name' => 'Joining fee',
            'fee_kind' => ProgramFeeKind::OneTime,
            'amount_paise' => 25_000,
        ], auth()->user());

        app(ChargeProgramFee::class)->charge($participation, $template, null, auth()->user());

        $this->assertSame(0, $this->outbox($channel, 'extended_hours_charged')->count());
    }

    public function test_an_answered_family_request_tells_the_guardian(): void
    {
        [, $channel, $guardian, $enrollment] = $this->family();
        features()->enable(Feature::Portal);
        $staff = $this->memberOf($this->workingSchool());

        $request = app(SubmitPortalRequest::class)->submit($enrollment, 'A copy of the result slip', person: $guardian);
        app(SubmitPortalRequest::class)->changeStatus($request, PortalRequestStatus::InReview, $staff);
        $this->assertSame(0, $this->outbox($channel, 'family_request_answered')->count());

        app(SubmitPortalRequest::class)->answer($request->fresh(), 'The slip is ready at the office.', $staff);

        $answered = $this->outbox($channel, 'family_request_answered')->first();
        $this->assertNotNull($answered);
        $this->assertSame('The slip is ready at the office.', $this->variables($answered)['response']);
        $this->assertSame('A copy of the result slip', $this->variables($answered)['subject']);
    }

    public function test_a_declined_family_request_tells_the_guardian(): void
    {
        [, $channel, $guardian, $enrollment] = $this->family();
        features()->enable(Feature::Portal);
        $staff = $this->memberOf($this->workingSchool());

        $request = app(SubmitPortalRequest::class)->submit($enrollment, 'An extra pickup', person: $guardian);
        app(SubmitPortalRequest::class)->changeStatus($request, PortalRequestStatus::Declined, $staff, 'Please ask at the office.');

        $this->assertSame('Please ask at the office.', $this->variables($this->outbox($channel, 'family_request_answered')->firstOrFail())['response']);
    }

    public function test_missing_workflow_flags_use_the_default_and_a_disabled_flag_stays_off(): void
    {
        [, $channel, $guardian, $enrollment] = $this->family();
        $channel->forceFill(['enabled_workflows' => ['tour_confirmation' => true]])->save();
        $teacher = $this->memberOf($this->workingSchool());
        $teacher->assignRole('teacher');
        $teacher->givePermissionTo('take attendance');

        $leave = app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, '2026-12-24', 'Family trip');
        app(DecideStudentGuardianLeaveRequest::class)->confirm($leave, $teacher);
        $this->assertSame(1, $this->outbox($channel, 'leave_decision')->count());

        $channel->forceFill(['enabled_workflows' => ['leave_decision' => false]])->save();
        $later = app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, '2026-12-28', 'Visit');
        app(DecideStudentGuardianLeaveRequest::class)->reject($later, $teacher);
        $this->assertSame(1, $this->outbox($channel, 'leave_decision')->count());
    }

    public function test_the_parent_menu_exposes_leave_injury_notes_and_family_requests(): void
    {
        [$school, $channel, $guardian, $enrollment] = $this->family();
        features()->enable(Feature::Portal);
        $program = $this->preschool($school);
        $this->participate($enrollment, $program);
        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::CheckIn, $program->id, Carbon::parse('2026-12-23 08:30:00'));
        app(RecordProgramAttendance::class)->record($enrollment, $school, AttendanceEventType::CheckOut, $program->id, Carbon::parse('2026-12-23 12:30:00'));

        $leave = app(RecordParentLeaveRequest::class)->record($guardian, $enrollment, '2026-12-24', 'Family trip');
        $teacher = $this->memberOf($school);
        $teacher->assignRole('teacher');
        $teacher->givePermissionTo('take attendance');
        app(DecideStudentGuardianLeaveRequest::class)->confirm($leave, $teacher);

        Sanctum::actingAs($guardian, ['parent-api']);

        $capabilities = $this->getJson('/api/v1/children')->assertOk()->json('data.0.menu_capabilities');
        $this->assertContains('leave_requests', $capabilities);
        $this->assertContains('injury_notes', $capabilities);
        $this->assertContains('family_requests', $capabilities);

        $attendance = $this->getJson('/api/v1/children/'.$enrollment->id.'/attendance?from=2026-12-23&to=2026-12-23')
            ->assertOk()
            ->json('days.0');
        $this->assertNotNull($attendance['checked_in_at']);
        $this->assertNotNull($attendance['checked_out_at']);

        $this->getJson('/api/v1/children/'.$enrollment->id.'/leave')
            ->assertOk()
            ->assertJsonPath('data.0.decision', 'accepted');

        $this->postJson('/api/v1/children/'.$enrollment->id.'/family-requests', [
            'subject' => 'A copy of the result slip',
            'message' => 'For a visa application.',
        ])->assertCreated()->assertJsonPath('status', 'submitted');

        $this->getJson('/api/v1/children/'.$enrollment->id.'/fees')
            ->assertOk()
            ->assertJsonStructure(['extended_hours_charges']);

        $token = $this->verificationToken($channel, $guardian, $enrollment);
        $headers = ['X-Autom8-Verification' => $token];
        $child = $enrollment->public_id;

        $this->signedGet('/api/v1/autom8/children/'.$child.'/attendance?date=2026-12-23', $channel, $headers)
            ->assertOk()
            ->assertJsonPath('status', 'present')
            ->assertJsonStructure(['checked_in_at', 'checked_out_at']);

        $this->signedGet('/api/v1/autom8/children/'.$child.'/leave', $channel, $headers)
            ->assertOk()
            ->assertJsonPath('leave_requests.0.decision', 'accepted');

        $this->signedGet('/api/v1/autom8/children/'.$child.'/injury-notes', $channel, $headers)
            ->assertOk()
            ->assertJsonPath('injury_notes', []);

        $this->signedGet('/api/v1/autom8/children/'.$child.'/family-requests', $channel, $headers)
            ->assertOk()
            ->assertJsonPath('family_requests.0.subject', 'A copy of the result slip');

        $this->signedGet('/api/v1/autom8/children/'.$child.'/fees', $channel, $headers)
            ->assertOk()
            ->assertJsonStructure(['extended_hours_charges']);

        $this->signedGet('/api/v1/autom8/children/'.$child.'/injury-notes', $channel)
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'verification_required');
    }

    public function test_a_guardian_can_submit_leave_and_a_family_request_from_whatsapp(): void
    {
        [, $channel, $guardian, $enrollment] = $this->family();
        features()->enable(Feature::Portal);
        $token = $this->verificationToken($channel, $guardian, $enrollment);
        $headers = ['X-Autom8-Verification' => $token];
        $child = $enrollment->public_id;

        $this->signedJsonPost('/api/v1/autom8/children/'.$child.'/leave', [
            'leave_date' => '2026-12-24',
            'note' => 'Family trip',
            'phone' => $guardian->phone,
        ], $channel, $headers)
            ->assertCreated()
            ->assertJsonPath('leave_request.status', 'pending');

        $this->signedJsonPost('/api/v1/autom8/children/'.$child.'/family-requests', [
            'subject' => 'A copy of the result slip',
            'phone' => $guardian->phone,
        ], $channel, $headers)
            ->assertCreated()
            ->assertJsonPath('family_request.subject', 'A copy of the result slip');
    }

    /**
     * @return array{0: School, 1: TenantWhatsappChannel, 2: User, 3: StudentRecord}
     */
    private function family(): array
    {
        $school = $this->workingSchool();
        $channel = TenantWhatsappChannel::factory()->forOrganization($school->organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'autom8_channel_id' => (string) Str::ulid(),
        ]);

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919876543210']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        return [$school, $channel, $guardian->fresh(), $enrollment->fresh()];
    }

    private function preschool(School $school): Program
    {
        $program = Program::query()->create([
            'school_id' => $school->id,
            'name' => 'Morning preschool',
            'type' => ProgramType::Preschool,
            'is_active' => true,
        ]);

        app(SaveProgramBatch::class)->ensureDefault($program, auth()->user() ?? User::factory()->create());

        return $program->fresh(['batches']) ?? $program;
    }

    private function participate(StudentRecord $student, Program $program): ProgramParticipation
    {
        $batch = $program->batches()->first()
            ?? app(SaveProgramBatch::class)->ensureDefault($program, auth()->user() ?? User::factory()->create());

        return ProgramParticipation::query()->create([
            'school_id' => $student->school_id,
            'program_id' => $program->id,
            'program_batch_id' => $batch->id,
            'student_record_id' => $student->id,
            'status' => ParticipationStatus::Active,
        ]);
    }

    /**
     * @return Builder<Autom8OutboxEvent>
     */
    private function outbox(TenantWhatsappChannel $channel, string $type)
    {
        return $channel->outboxEvents()->where('event_type', $type);
    }

    /**
     * @return array<string, string>
     */
    private function variables(Autom8OutboxEvent $event): array
    {
        return $event->payload['variables'];
    }

    private function verificationToken(TenantWhatsappChannel $channel, User $guardian, StudentRecord $enrollment): string
    {
        return (string) $this->signedJsonPost('/api/v1/autom8/verification', [
            'phone' => $guardian->phone,
            'child_id' => $enrollment->public_id,
            'method' => 'otp',
            'code' => config('autom8.testing_lookup_code'),
        ], $channel)->assertOk()->json('verification_token');
    }

    /**
     * @param  array<string, string>  $extraHeaders
     */
    private function signedGet(string $pathAndQuery, TenantWhatsappChannel $channel, array $extraHeaders = []): TestResponse
    {
        $signed = app(Autom8PartnerRequestSigner::class)->sign('GET', $pathAndQuery, '', (string) Str::ulid());

        return $this->call('GET', $pathAndQuery, [], [], [], $this->partnerServerHeaders($signed['headers'], $channel, $extraHeaders));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $extraHeaders
     */
    private function signedJsonPost(string $path, array $payload, TenantWhatsappChannel $channel, array $extraHeaders = []): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signed = app(Autom8PartnerRequestSigner::class)->sign('POST', $path, $body, (string) Str::ulid());

        return $this->call(
            'POST',
            $path,
            [],
            [],
            [],
            array_merge($this->partnerServerHeaders($signed['headers'], $channel, $extraHeaders), [
                'CONTENT_TYPE' => 'application/json',
            ]),
            $body,
        );
    }

    /**
     * @param  array<string, string>  $signedHeaders
     * @param  array<string, string>  $extraHeaders
     * @return array<string, string>
     */
    private function partnerServerHeaders(array $signedHeaders, TenantWhatsappChannel $channel, array $extraHeaders = []): array
    {
        $server = [];

        foreach (array_merge($signedHeaders, [
            'X-Autom8-Channel-Id' => (string) $channel->autom8_channel_id,
        ], $extraHeaders) as $name => $value) {
            $server['HTTP_'.str_replace('-', '_', strtoupper($name))] = $value;
        }

        $server['HTTP_ACCEPT'] = 'application/json';

        return $server;
    }
}
