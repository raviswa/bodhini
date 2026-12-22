<?php

namespace Tests\Feature;

use App\Actions\Attendance\SaveAttendanceSetting;
use App\Actions\Identity\ChangeGuardianLink;
use App\Enums\PickupVerificationMode;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ParentPwaParityTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: StudentRecord}
     */
    private function guardianWithChild(): array
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $guardian = User::factory()->create(['phone' => '+919811122233']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($this->workingSchool()));

        return [$guardian, $enrollment];
    }

    public function test_children_payload_includes_menu_capabilities(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->getJson('/api/v1/children')
            ->assertOk()
            ->assertJsonPath('data.0.enrollment_id', $enrollment->id)
            ->assertJsonStructure(['data' => [['menu_capabilities']]])
            ->assertJsonFragment(['fees_and_receipts'])
            ->assertJsonFragment(['update_health'])
            ->assertJsonFragment(['refer_friend']);
    }

    public function test_parent_can_report_leave_and_talk_and_tour(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->postJson('/api/v1/children/'.$enrollment->id.'/leave', [
            'leave_date' => now()->addDay()->toDateString(),
            'note' => 'Family trip',
        ])->assertCreated()->assertJsonPath('status', 'pending');

        $this->postJson('/api/v1/children/'.$enrollment->id.'/talk', [
            'reason' => 'Need fee clarification',
        ])->assertCreated();

        $this->postJson('/api/v1/children/'.$enrollment->id.'/tour', [
            'child_name' => 'Sibling',
        ])->assertCreated();
    }

    public function test_manage_pickups_capability_hidden_when_verification_off(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();

        app(SaveAttendanceSetting::class)->saveCampusDefault($enrollment->school, [
            'mode' => 'in_out',
            'pickup_verification' => PickupVerificationMode::Off->value,
        ], $this->memberOf($enrollment->school));

        Sanctum::actingAs($guardian, ['parent-api']);

        $capabilities = $this->getJson('/api/v1/children')->json('data.0.menu_capabilities');
        $this->assertIsArray($capabilities);
        $this->assertNotContains('manage_pickups', $capabilities);
    }
}
