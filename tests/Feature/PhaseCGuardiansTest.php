<?php

namespace Tests\Feature;

use App\Actions\IdCard\IssueIdCredential;
use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Identity\SaveAuthorisedPickup;
use App\Actions\Identity\UpdateGuardianLink;
use App\Enums\GuardianConsentKind;
use App\Enums\IdCredentialSubjectType;
use App\Livewire\StudentAuthorisedPickups;
use App\Livewire\StudentGuardians;
use App\Models\School;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\Parent\GuardianLinkConsent;
use App\Services\Scanner\ProcessScannerScan;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class PhaseCGuardiansTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_student_profile_shows_guardians_and_pickups_sections(): void
    {
        $this->authorized_user(['read student', 'read parent', 'update parent']);
        $actor = auth()->user();

        $student = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;
        $parent = User::factory()->create();
        $parent->assignRole('parent');
        $parent->parentRecord()->create(['user_id' => $parent->id]);
        app(ChangeGuardianLink::class)->link($parent, $student, $actor);

        app(SaveAuthorisedPickup::class)->create(
            $student->studentRecord,
            ['name' => 'Ravi Uncle', 'phone' => '9000000001', 'relationship' => 'Uncle'],
            $actor,
        );

        $this->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('Parents and guardians')
            ->assertSee($parent->name)
            ->assertSee('Authorised pickups')
            ->assertSee('Ravi Uncle');
    }

    public function test_fee_payer_flag_is_unique_per_learner(): void
    {
        $student = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;
        $first = User::factory()->create();
        $first->assignRole('parent');
        $first->parentRecord()->create(['user_id' => $first->id]);
        $second = User::factory()->create();
        $second->assignRole('parent');
        $second->parentRecord()->create(['user_id' => $second->id]);

        $this->authorized_user(['update parent']);
        $actor = auth()->user();

        $links = app(ChangeGuardianLink::class);
        $updates = app(UpdateGuardianLink::class);

        $links->link($first, $student, $actor);
        $links->link($second, $student, $actor);
        $updates->update($first, $student, ['is_fee_payer' => true], $actor);
        $updates->update($second, $student, ['is_fee_payer' => true], $actor);

        $student->refresh();

        $this->assertFalse((bool) $student->parents()->whereKey($first->parentRecord->id)->first()->pivot->is_fee_payer);
        $this->assertTrue((bool) $student->parents()->whereKey($second->parentRecord->id)->first()->pivot->is_fee_payer);
    }

    public function test_id_issue_refuses_photo_without_consent(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $student = $enrollment->user;
        $student->forceFill(['profile_photo_path' => 'profile-photos/test.jpg'])->save();

        $parent = User::factory()->create();
        $parent->assignRole('parent');
        $parent->parentRecord()->create(['user_id' => $parent->id]);
        $this->authorized_user(['issue id cards']);
        app(ChangeGuardianLink::class)->link($parent, $student, auth()->user());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('parental consent');

        app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $enrollment->id,
            School::query()->findOrFail($this->workingSchool()->id),
            auth()->user(),
        );
    }

    public function test_id_issue_allows_photo_after_consent(): void
    {
        $this->authorized_user(['issue id cards']);
        $actor = auth()->user();

        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $student = $enrollment->user;
        $student->forceFill(['profile_photo_path' => 'profile-photos/test.jpg'])->save();

        $parent = User::factory()->create();
        $parent->assignRole('parent');
        $parent->parentRecord()->create(['user_id' => $parent->id]);
        app(ChangeGuardianLink::class)->link($parent, $student, $actor);
        app(UpdateGuardianLink::class)->recordConsent($parent, $student, GuardianConsentKind::PhotoOnId, $actor, true);

        $issued = app(IssueIdCredential::class)->issue(
            IdCredentialSubjectType::StudentRecord,
            $enrollment->id,
            School::query()->findOrFail($this->workingSchool()->id),
            $actor,
        );

        $this->assertNotEmpty($issued['token']);
    }

    public function test_scanner_hides_health_alerts_without_consent(): void
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        StudentHealthRecord::query()->create([
            'student_record_id' => $enrollment->id,
            'school_id' => $enrollment->school_id,
            'allergies' => 'Peanuts',
            'conditions' => 'Asthma',
        ]);

        $this->assertFalse(app(GuardianLinkConsent::class)->has($enrollment->user, GuardianConsentKind::HealthShare));

        $alerts = (new \ReflectionClass(ProcessScannerScan::class))
            ->getMethod('childAlerts')
            ->invoke(app(ProcessScannerScan::class), $enrollment->id);

        $this->assertFalse($alerts['has_allergy_alert']);
        $this->assertFalse($alerts['has_medical_alert']);
    }

    public function test_livewire_can_record_guardian_consent(): void
    {
        $this->authorized_user(['read student', 'read parent', 'update parent', 'update student']);
        $actor = auth()->user();

        $student = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;
        $parent = User::factory()->create();
        $parent->assignRole('parent');
        $parent->parentRecord()->create(['user_id' => $parent->id]);
        app(ChangeGuardianLink::class)->link($parent, $student, $actor);

        Livewire::test(StudentGuardians::class, ['student' => $student])
            ->call('toggleConsent', $parent->parentRecord->id, GuardianConsentKind::PhotoOnId->value)
            ->assertSet('guardians.0.photo_consent', true);

        $this->assertTrue(app(GuardianLinkConsent::class)->has($student, GuardianConsentKind::PhotoOnId));
    }

    public function test_livewire_can_add_authorised_pickup(): void
    {
        $student = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id])->user;

        $this->authorized_user(['read student', 'read parent', 'update parent']);

        Livewire::test(StudentAuthorisedPickups::class, ['student' => $student])
            ->call('openCreate')
            ->set('name', 'Neighbour')
            ->set('phone', '9888877777')
            ->call('save')
            ->assertSet('pickups.0.name', 'Neighbour');

        $this->assertDatabaseHas('authorised_pickups', [
            'student_record_id' => $student->studentRecord->id,
            'name' => 'Neighbour',
        ]);
    }
}
