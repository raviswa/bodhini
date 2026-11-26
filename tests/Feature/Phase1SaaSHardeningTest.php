<?php

namespace Tests\Feature;

use App\Actions\Organization\CreateOperatingEntity;
use App\Actions\Organization\OnboardOrganization;
use App\Actions\Organization\SetOrganizationSubscription;
use App\Enums\AuditAction;
use App\Enums\SubscriptionStatus;
use App\Livewire\SetSchool;
use App\Models\OperatingEntity;
use App\Models\Organization;
use App\Models\OrganizationSubscriptionEvent;
use App\Models\School;
use App\Models\SchoolDomain;
use App\Models\User;
use App\Services\School\DomainContext;
use App\Services\School\SchoolService;
use App\Support\AppBranding;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Tests\TestCase;

class Phase1SaaSHardeningTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_organizations_receive_slug_branding_and_subscription_events(): void
    {
        $actor = User::factory()->platformAdmin()->create();
        $organization = Organization::factory()->create([
            'name' => 'Vidhya Sadhan',
            'slug' => 'vidhya-sadhan',
        ]);

        $this->assertSame('vidhya-sadhan', $organization->slug);
        $this->assertInstanceOf(AppBranding::class, $organization->branding());
        $this->assertSame('Vidhya Sadhan', $organization->branding()->displayName);

        app(SetOrganizationSubscription::class)->set(
            $organization,
            SubscriptionStatus::PastDue,
            null,
            $actor,
            [
                'plan_code' => 'starter',
                'max_campuses' => 1,
                'max_children' => 120,
                'reason' => 'Invoice unpaid',
            ],
        );

        $organization->refresh();

        $this->assertSame(SubscriptionStatus::PastDue, $organization->subscription_status);
        $this->assertSame('starter', $organization->plan_code);
        $this->assertSame(1, $organization->max_campuses);
        $this->assertSame(120, $organization->max_children);
        $this->assertDatabaseHas('organization_subscription_events', [
            'organization_id' => $organization->id,
            'to_status' => SubscriptionStatus::PastDue->value,
            'plan_code' => 'starter',
            'actor_id' => $actor->id,
            'reason' => 'Invoice unpaid',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::OrganizationSubscriptionChanged->value,
            'actor_id' => $actor->id,
        ]);

        $this->expectException(\RuntimeException::class);
        OrganizationSubscriptionEvent::query()->firstOrFail()->update(['reason' => 'changed']);
    }

    public function test_onboarding_provisions_a_verified_tenant_subdomain_when_configured(): void
    {
        config([
            'tenancy.tenant_base_domain' => 'bodhini.test',
            'tenancy.platform_host' => 'admin.bodhini.test',
        ]);

        $actor = User::factory()->platformAdmin()->create();

        $result = app(OnboardOrganization::class)->onboard([
            'name' => 'Vidhya Sadhan',
            'code' => 'VSADHAN',
            'trial_ends_at' => now()->addDays(14)->toDateString(),
            'campus_name' => 'Main',
            'campus_address' => '1 Temple Road',
            'campus_country' => 'India',
            'campus_state' => 'Tamil Nadu',
            'campus_city' => 'Chennai',
            'campus_postal_code' => '600001',
            'admin_name' => 'Centre Admin',
            'admin_email' => 'admin@vidhyasadhan.test',
        ], $actor);

        $organization = $result['organization'];
        $school = $result['school'];

        $this->assertNotEmpty($organization->slug);
        $this->assertTrue($organization->canAddCampus() || $organization->max_campuses === null);

        $domain = SchoolDomain::query()
            ->where('organization_id', $organization->id)
            ->where('host', $organization->slug.'.bodhini.test')
            ->firstOrFail();

        $this->assertTrue($domain->isVerified());
        $this->assertTrue($domain->is_primary);
        $this->assertSame($school->id, $domain->school_id);
    }

    public function test_domain_context_resolves_platform_and_tenant_hosts(): void
    {
        config([
            'tenancy.tenant_base_domain' => 'bodhini.test',
            'tenancy.platform_host' => 'admin.bodhini.test',
        ]);

        $organization = Organization::factory()->create(['slug' => 'vidhya-sadhan']);
        SchoolDomain::factory()->create([
            'organization_id' => $organization->id,
            'host' => 'vidhya-sadhan.bodhini.test',
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        $platform = app(DomainContext::class);
        $platform->resolveFor(Request::create('https://admin.bodhini.test/organizations'));
        $this->assertTrue($platform->isPlatformHost());
        $this->assertNull($platform->tenantSlug());

        $tenant = app(DomainContext::class);
        $tenant->forget();
        $tenant->resolveFor(Request::create('https://vidhya-sadhan.bodhini.test/dashboard'));
        $this->assertFalse($tenant->isPlatformHost());
        $this->assertSame('vidhya-sadhan', $tenant->tenantSlug());
        $this->assertSame($organization->id, $tenant->organization()?->id);
    }

    public function test_opening_a_campus_as_platform_without_membership_is_audited(): void
    {
        $school = School::factory()->create();
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform);

        Livewire::test(SetSchool::class)
            ->set('school_id', $school->id)
            ->call('setSchool')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertFalse($platform->fresh()->belongsToSchool($school));
        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::PlatformCampusOpened->value,
            'actor_id' => $platform->id,
            'school_id' => $school->id,
        ]);
    }

    public function test_users_may_have_a_unique_phone_without_an_email(): void
    {
        $user = User::factory()->create([
            'email' => null,
            'phone' => '+919876543210',
        ]);

        $this->assertNull($user->fresh()->email);
        $this->assertSame('+919876543210', $user->fresh()->phone);

        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create([
            'email' => 'other@example.test',
            'phone' => '+919876543210',
        ]);
    }

    public function test_campus_limit_blocks_extra_campuses(): void
    {
        $organization = Organization::factory()->create([
            'max_campuses' => 1,
        ]);
        School::factory()->for($organization)->create();

        $this->assertFalse($organization->fresh()->canAddCampus());

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(SchoolService::class)->createSchool([
            'organization_id' => $organization->id,
            'name' => 'Second Campus',
            'address' => '2 Side Street',
            'country' => 'India',
            'state' => 'Tamil Nadu',
            'city' => 'Chennai',
            'postal_code' => '600002',
        ]);
    }

    public function test_school_domains_are_queryable_in_organization_scope(): void
    {
        $mine = Organization::factory()->create();
        $theirs = Organization::factory()->create();

        $myDomain = SchoolDomain::factory()->create([
            'organization_id' => $mine->id,
            'host' => 'mine.example.test',
            'verified_at' => now(),
        ]);
        SchoolDomain::factory()->create([
            'organization_id' => $theirs->id,
            'host' => 'theirs.example.test',
            'verified_at' => now(),
        ]);

        $results = SchoolDomain::query()->inOrganization($mine)->get();

        $this->assertTrue($results->contains($myDomain));
        $this->assertCount(1, $results);
    }

    public function test_onboarding_attaches_campus_to_an_owned_operating_entity(): void
    {
        config(['tenancy.tenant_base_domain' => '']);

        $actor = User::factory()->platformAdmin()->create();
        $result = app(OnboardOrganization::class)->onboard([
            'name' => 'Vidhya Sadhan',
            'trial_ends_at' => now()->addDays(14)->toDateString(),
            'campus_name' => 'Main',
            'campus_address' => '1 Temple Road',
            'campus_country' => 'India',
            'campus_state' => 'Tamil Nadu',
            'campus_city' => 'Chennai',
            'campus_postal_code' => '600001',
            'admin_name' => 'Centre Admin',
            'admin_email' => 'admin@vidhyasadhan.test',
        ], $actor);

        $this->assertInstanceOf(OperatingEntity::class, $result['operating_entity']);
        $this->assertSame($result['organization']->id, $result['operating_entity']->organization_id);
        $this->assertSame($result['operating_entity']->id, $result['school']->operating_entity_id);
        $this->assertSame(1, $result['organization']->operatingEntities()->count());
    }

    public function test_franchisee_operating_entities_do_not_share_campuses(): void
    {
        $brand = Organization::factory()->create(['name' => 'Brand Co']);
        $franchiseeA = app(CreateOperatingEntity::class)->create($brand, ['name' => 'Franchisee A']);
        $franchiseeB = app(CreateOperatingEntity::class)->create($brand, ['name' => 'Franchisee B']);

        $campusA = School::factory()->create([
            'organization_id' => $brand->id,
            'operating_entity_id' => $franchiseeA->id,
            'name' => 'A Centre',
        ]);
        $campusB = School::factory()->create([
            'organization_id' => $brand->id,
            'operating_entity_id' => $franchiseeB->id,
            'name' => 'B Centre',
        ]);

        $aCampuses = School::query()->where('operating_entity_id', $franchiseeA->id)->pluck('id');
        $bCampuses = School::query()->where('operating_entity_id', $franchiseeB->id)->pluck('id');

        $this->assertTrue($aCampuses->contains($campusA->id));
        $this->assertFalse($aCampuses->contains($campusB->id));
        $this->assertTrue($bCampuses->contains($campusB->id));
        $this->assertFalse($bCampuses->contains($campusA->id));
    }
}
