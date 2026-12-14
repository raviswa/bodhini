<?php

namespace Tests\Feature;

use App\Actions\Organization\GrantOrganizationMembership;
use App\Enums\AccountStatus;
use App\Enums\AuditAction;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Livewire\OnboardOrganizationForm;
use App\Livewire\OrganizationSubscription;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\School;
use App\Models\User;
use App\Services\School\SchoolContext;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TenantOnboardingTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_a_platform_administrator_onboards_an_organization_campus_and_invited_admin(): void
    {
        $actor = User::factory()->platformAdmin()->create();

        Livewire::actingAs($actor)
            ->test(OnboardOrganizationForm::class)
            ->set('name', 'Northside Preschools')
            ->set('campusName', 'Andheri')
            ->set('campusAddress', '12 Linking Road')
            ->set('campusCountry', 'India')
            ->set('campusState', 'Maharashtra')
            ->set('campusCity', 'Mumbai')
            ->set('campusPostalCode', '400053')
            ->set('adminName', 'Asha Mehta')
            ->set('adminEmail', 'asha@example.test')
            ->set('trialEndsAt', now()->addDays(14)->toDateString())
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('organizations.show', Organization::query()->where('name', 'Northside Preschools')->firstOrFail()));

        $organization = Organization::query()->where('name', 'Northside Preschools')->firstOrFail();
        $school = School::query()->where('name', 'Andheri')->firstOrFail();
        $admin = User::query()->where('email', 'asha@example.test')->firstOrFail();

        $this->assertSame($organization->id, $school->organization_id);
        $this->assertNotNull($school->operating_entity_id);
        $this->assertSame($organization->id, $school->operatingEntity->organization_id);
        $this->assertNotEmpty($organization->slug);
        $this->assertNotNull($organization->app_branding);
        $this->assertSame(SubscriptionStatus::Trial, $organization->subscription_status);
        $this->assertDatabaseHas('operating_entities', [
            'organization_id' => $organization->id,
            'id' => $school->operating_entity_id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::OperatingEntityCreated->value,
            'actor_id' => $actor->id,
        ]);
        $this->assertNotNull($organization->trial_ends_at);
        $this->assertSame(AccountStatus::Invited, $admin->account_status);
        $this->assertTrue($admin->belongsToSchool($school));
        $this->assertFalse($actor->fresh()->belongsToSchool($school));

        $membership = OrganizationMembership::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $admin->id)
            ->firstOrFail();
        $this->assertTrue($membership->hasFullAuthority());

        school_context()->set($school, remember: false);
        $this->assertTrue($admin->fresh()->hasRole(Role::Admin->value));

        $this->assertDatabaseHas('account_invitations', ['user_id' => $admin->id]);
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::OrganizationOnboarded->value,
            'actor_id' => $actor->id,
            'school_id' => $school->id,
        ]);
    }

    public function test_onboarding_accepts_a_trial_end_after_the_mysql_timestamp_limit(): void
    {
        $actor = User::factory()->platformAdmin()->create();
        $trialEndsAt = '2040-12-27';

        Livewire::actingAs($actor)
            ->test(OnboardOrganizationForm::class)
            ->set('name', 'Vidhya Sadhan Montessori Preschool')
            ->set('campusName', 'Main Campus')
            ->set('campusAddress', '7 Venkateshwara Nagar Main Road')
            ->set('campusCountry', 'India')
            ->set('campusState', 'Tamil Nadu')
            ->set('campusCity', 'Chennai')
            ->set('campusPostalCode', '600001')
            ->set('adminName', 'Campus Admin')
            ->set('adminEmail', 'campus-admin@example.test')
            ->set('trialEndsAt', $trialEndsAt)
            ->call('save')
            ->assertHasNoErrors();

        $organization = Organization::query()
            ->where('name', 'Vidhya Sadhan Montessori Preschool')
            ->firstOrFail();

        $this->assertSame(SubscriptionStatus::Trial, $organization->subscription_status);
        $this->assertSame($trialEndsAt, $organization->trial_ends_at?->toDateString());
    }

    public function test_an_organization_administrator_cannot_onboard_another_organization(): void
    {
        $organization = Organization::factory()->create();
        $manager = User::factory()->create();
        app(GrantOrganizationMembership::class)->grant($manager, $organization);
        $organizations = Organization::query()->count();

        $this->actingAs($manager)->get(route('organizations.create'))->assertForbidden();

        Livewire::actingAs($manager)
            ->test(OnboardOrganizationForm::class)
            ->assertForbidden();

        $this->assertSame($organizations, Organization::query()->count());
    }

    public function test_past_due_and_suspended_organizations_block_tenant_users(): void
    {
        $organization = Organization::factory()->create();
        $school = School::factory()->for($organization)->create();
        $member = $this->memberOf($school);
        $manager = $this->memberOf($school);
        app(GrantOrganizationMembership::class)->grant($manager, $organization);

        foreach ([SubscriptionStatus::Trial, SubscriptionStatus::Active] as $status) {
            $organization->forceFill([
                'subscription_status' => $status,
                'trial_ends_at' => $status === SubscriptionStatus::Trial ? now()->addWeek() : null,
            ])->save();

            // AuthenticateSession compares the password hash stored in the
            // session; switching users without clearing it redirects to login.
            $this->flushSession();

            $this->actingAs($member)
                ->withSession([SchoolContext::SESSION_KEY => $school->id])
                ->get(route('organizations.show', $organization))
                ->assertForbidden();

            $this->flushSession();

            $this->actingAs($manager)
                ->withSession([SchoolContext::SESSION_KEY => $school->id])
                ->get(route('organizations.show', $organization))
                ->assertOk()
                ->assertSee($status->label());
        }

        foreach ([SubscriptionStatus::PastDue, SubscriptionStatus::Suspended] as $status) {
            $organization->forceFill(['subscription_status' => $status])->save();

            $locked = route('tenant.locked', ['organization' => $organization->id]);

            $this->flushSession();

            $this->actingAs($member)
                ->withSession([SchoolContext::SESSION_KEY => $school->id])
                ->get(route('organizations.show', $organization))
                ->assertRedirect($locked);

            $this->flushSession();

            $this->actingAs($manager)
                ->withSession([SchoolContext::SESSION_KEY => $school->id])
                ->get(route('organizations.show', $organization))
                ->assertRedirect($locked);

            $this->flushSession();

            $this->actingAs($member)
                ->withSession([SchoolContext::SESSION_KEY => $school->id])
                ->get($locked)
                ->assertOk()
                ->assertSee($status->label())
                ->assertSee($status->lockMessage());
        }
    }

    public function test_the_platform_administrator_can_open_a_locked_organization_and_change_its_status(): void
    {
        $organization = Organization::factory()->create([
            'subscription_status' => SubscriptionStatus::Suspended,
        ]);
        $school = School::factory()->for($organization)->create();
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->withSession([SchoolContext::SESSION_KEY => $school->id])
            ->get(route('organizations.show', $organization))
            ->assertOk()
            ->assertSee('Suspended');

        Livewire::actingAs($platform)
            ->test(OrganizationSubscription::class, ['organization' => $organization])
            ->set('status', SubscriptionStatus::Active->value)
            ->set('trialEndsAt', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(SubscriptionStatus::Active, $organization->fresh()->subscription_status);
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::OrganizationSubscriptionChanged->value,
            'actor_id' => $platform->id,
        ]);

        $manager = $this->memberOf($school);
        app(GrantOrganizationMembership::class)->grant($manager, $organization);

        Livewire::actingAs($manager)
            ->test(OrganizationSubscription::class, ['organization' => $organization])
            ->assertForbidden();
    }

    public function test_an_existing_organization_stays_active(): void
    {
        $organization = Organization::factory()->create();

        $this->assertSame(SubscriptionStatus::Active, $organization->fresh()->subscription_status);
        $this->assertTrue($organization->fresh()->isOperable());
    }
}
