<?php

namespace Tests\Feature;

use App\Actions\IdCard\DeactivateIdCredential;
use App\Actions\IdCard\IssueIdCredential;
use App\Actions\IdCard\ReplaceIdCredential;
use App\Actions\IdCard\ResolveIdCredential;
use App\Enums\AuditAction;
use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Services\IdCard\IdCardDesignCatalog;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class IdCredentialTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_child_receives_an_active_credential_with_a_one_time_token(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards']);
        $actor = auth()->user();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            $actor,
        );

        $this->assertTrue($issued['credential']->isScannable());
        $this->assertNotEmpty($issued['token']);
        $this->assertStringContainsString('/c/', $issued['public_url']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $issued['qr_data_uri']);
        $this->assertSame(
            hash('sha256', $issued['token']),
            $issued['credential']->token_hash,
        );
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::IdCredentialIssued->value,
            'actor_id' => $actor->id,
        ]);
    }

    public function test_a_staff_member_can_receive_a_credential(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards']);
        $staff = StaffProfile::factory()->create(['school_id' => $school->id]);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StaffProfile,
            $staff->id,
            $school,
            auth()->user(),
        );

        $this->assertSame(IdCredentialSubjectType::StaffProfile, $issued['credential']->subject_type);
        $this->assertSame($staff->id, $issued['credential']->subject_id);
    }

    public function test_a_second_active_credential_for_the_same_person_is_refused(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards']);
        $actor = auth()->user();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            $actor,
        );

        $this->expectException(InvalidArgumentException::class);

        app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            $actor,
        );
    }

    public function test_replacing_a_credential_invalidates_the_old_token(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards']);
        $actor = auth()->user();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $first = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            $actor,
        );

        $second = app(ReplaceIdCredential::class)->replace(
            $first['credential'],
            'Lost card',
            $actor,
        );

        $this->assertSame(IdCredentialStatus::Replaced, $first['credential']->fresh()->status);
        $this->assertSame(IdCredentialStatus::Active, $second['credential']->status);
        $this->assertNull(app(ResolveIdCredential::class)->resolve($first['token'], $school->id));
        $this->assertNotNull(app(ResolveIdCredential::class)->resolve($second['token'], $school->id));
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::IdCredentialReplaced->value,
            'actor_id' => $actor->id,
        ]);
    }

    public function test_deactivating_a_credential_stops_resolution(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards']);
        $actor = auth()->user();
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            $actor,
        );

        app(DeactivateIdCredential::class)->deactivate($issued['credential'], 'Left school', $actor);

        $this->assertSame(IdCredentialStatus::Deactivated, $issued['credential']->fresh()->status);
        $this->assertNull(app(ResolveIdCredential::class)->resolve($issued['token'], $school->id));
    }

    public function test_a_token_from_another_campus_does_not_resolve_when_scoped(): void
    {
        $school = $this->workingSchool();
        $other = School::factory()->create();
        $this->authorized_user(['issue id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $this->assertNull(app(ResolveIdCredential::class)->resolve($issued['token'], $other->id));
        $this->assertNotNull(app(ResolveIdCredential::class)->resolve($issued['token'], $school->id));
    }

    public function test_the_design_catalog_has_matching_landscape_and_portrait_templates(): void
    {
        $designs = app(IdCardDesignCatalog::class)->all();

        $this->assertCount(34, $designs);
        $this->assertCount(17, array_filter($designs, fn (array $design): bool => $design['orientation']->value === 'landscape'));
        $this->assertCount(17, array_filter($designs, fn (array $design): bool => $design['orientation']->value === 'portrait'));
        $this->assertArrayHasKey('primary', $designs[0]['colours']);
        $this->assertArrayHasKey('background', $designs[0]['colours']);
    }

    public function test_credential_events_are_append_only(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['issue id cards']);
        $student = StudentRecord::factory()->create(['school_id' => $school->id]);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $student->id,
            $school,
            auth()->user(),
        );

        $event = $issued['credential']->events()->firstOrFail();

        $this->expectException(\RuntimeException::class);
        $event->update(['reason' => 'no']);
    }
}
