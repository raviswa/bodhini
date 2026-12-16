<?php

namespace Tests\Feature;

use App\Actions\Identity\ChangeGuardianLink;
use App\Actions\Wellbeing\RecordHealthInformation;
use App\Enums\AuditAction;
use App\Models\AuditEvent;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentHealthApiTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: StudentRecord}
     */
    private function guardianWithChild(): array
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $guardian = User::factory()->create(['phone' => '+919888877766']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);

        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($this->workingSchool()));

        return [$guardian, $enrollment];
    }

    public function test_guardian_reads_health_without_staff_notes(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        app(RecordHealthInformation::class)->record($enrollment, [
            'blood_group' => 'O+',
            'allergies' => 'Peanuts',
            'notes' => 'Staff only: see nurse',
        ], $guardian);
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->getJson('/api/v1/children/'.$enrollment->id.'/health')
            ->assertOk()
            ->assertJsonPath('data.blood_group', 'O+')
            ->assertJsonPath('data.allergies', 'Peanuts')
            ->assertJsonMissingPath('data.notes')
            ->assertDontSee('Staff only');
    }

    public function test_guardian_reads_empty_health_for_child_without_record(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->getJson('/api/v1/children/'.$enrollment->id.'/health')
            ->assertOk()
            ->assertJsonPath('data.blood_group', null)
            ->assertJsonPath('data.enrollment_id', $enrollment->id);
    }

    public function test_guardian_can_patch_whitelisted_health_fields(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        app(RecordHealthInformation::class)->record($enrollment, ['notes' => 'Staff note'], $guardian);
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->patchJson('/api/v1/children/'.$enrollment->id.'/health', [
            'blood_group' => 'A+',
            'conditions' => 'Asthma',
            'allergies' => 'Dust',
            'medications' => 'Inhaler',
            'dietary_needs' => 'Vegetarian',
        ])
            ->assertOk()
            ->assertJsonPath('data.blood_group', 'A+')
            ->assertJsonPath('data.conditions', 'Asthma')
            ->assertJsonPath('data.dietary_needs', 'Vegetarian');

        $record = StudentHealthRecord::query()->where('student_record_id', $enrollment->id)->firstOrFail();

        $this->assertSame('Inhaler', $record->medications);
        $this->assertSame('Staff note', $record->notes);
        $this->assertSame($guardian->id, $record->updated_by);
        $this->assertTrue(AuditEvent::query()->where('action', AuditAction::ParentChildHealthPatched)->exists());
    }

    public function test_guardian_cannot_patch_notes_name_or_birthday(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        foreach (['notes' => 'Hacked', 'name' => 'New Name', 'birthday' => '2015-01-01'] as $field => $value) {
            $this->patchJson('/api/v1/children/'.$enrollment->id.'/health', [$field => $value])
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }

        $this->assertSame(0, StudentHealthRecord::query()->where('student_record_id', $enrollment->id)->count());
    }

    public function test_guardian_cannot_read_or_patch_another_childs_health(): void
    {
        [$guardian] = $this->guardianWithChild();
        $other = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->getJson('/api/v1/children/'.$other->id.'/health')->assertNotFound();
        $this->patchJson('/api/v1/children/'.$other->id.'/health', ['allergies' => 'None'])->assertNotFound();
    }
}
