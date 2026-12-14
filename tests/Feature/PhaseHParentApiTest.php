<?php

namespace Tests\Feature;

use App\Actions\Identity\ChangeGuardianLink;
use App\Models\StudentRecord;
use App\Models\User;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PhaseHParentApiTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    private function guardianWithChild(): array
    {
        $enrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);
        $student = $enrollment->user;
        $guardian = User::factory()->create(['phone' => '+919888877766']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);

        $staff = $this->memberOf($this->workingSchool());
        app(ChangeGuardianLink::class)->link($guardian, $student, $staff);

        return [$guardian, $enrollment];
    }

    public function test_otp_verify_issues_parent_api_token(): void
    {
        [$guardian] = $this->guardianWithChild();

        $this->postJson('/api/v1/auth/otp/request', ['phone' => $guardian->phone])->assertOk();

        $response = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => $guardian->phone,
            'code' => config('bodhini-parent-api.testing_otp'),
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'token_type']);
    }

    public function test_parent_can_list_children_and_fees_but_not_other_families(): void
    {
        [$guardian, $enrollment] = $this->guardianWithChild();
        Sanctum::actingAs($guardian, ['parent-api']);

        $this->getJson('/api/v1/children')
            ->assertOk()
            ->assertJsonPath('data.0.enrollment_id', $enrollment->id);

        $this->getJson('/api/v1/children/'.$enrollment->id.'/fees')
            ->assertOk()
            ->assertJsonStructure(['balance_paise', 'balance_inr']);

        $otherEnrollment = StudentRecord::factory()->create(['school_id' => $this->workingSchool()->id]);

        $this->getJson('/api/v1/children/'.$otherEnrollment->id.'/fees')->assertNotFound();
    }

    public function test_parent_pwa_page_is_public(): void
    {
        $this->get(route('parent.app'))
            ->assertOk()
            ->assertSee('Parent app', false);
    }
}
