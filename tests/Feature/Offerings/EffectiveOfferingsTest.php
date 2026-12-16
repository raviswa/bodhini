<?php

namespace Tests\Feature\Offerings;

use App\Actions\Offerings\SetCampusOfferingOverrides;
use App\Actions\Offerings\SetOrganizationOfferings;
use App\Enums\AuditAction;
use App\Enums\Offering;
use App\Models\AuditEvent;
use App\Models\Organization;
use App\Models\School;
use App\Models\User;
use App\Services\Modules\EffectiveOfferings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Tests\TestCase;

class EffectiveOfferingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_offerings_are_resolved_and_audited(): void
    {
        $organization = Organization::factory()->create();
        $actor = User::factory()->create();

        app(SetOrganizationOfferings::class)->set(
            $organization,
            [Offering::Preschool, Offering::Daycare],
            $actor,
        );

        $resolved = app(EffectiveOfferings::class)->forOrganization($organization);

        $this->assertSame(
            [Offering::Daycare, Offering::Preschool],
            $resolved,
        );

        $this->assertDatabaseHas('audit_events', [
            'action' => AuditAction::OrganizationOfferingsChanged->value,
            'actor_id' => $actor->id,
            'subject_type' => $organization->getMorphClass(),
            'subject_id' => $organization->id,
        ]);

        $event = AuditEvent::query()->where('action', AuditAction::OrganizationOfferingsChanged)->first();
        $this->assertSame(['daycare', 'preschool'], $event?->context['after'] ?? null);
    }

    public function test_campus_inherits_organization_offerings_until_overridden(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Enrichment, Offering::Tuition]);

        $effective = app(EffectiveOfferings::class);

        $this->assertFalse($effective->campusHasOverrides($campus));
        $this->assertSame(
            [Offering::Enrichment, Offering::Tuition],
            $effective->forCampus($campus),
        );

        app(SetCampusOfferingOverrides::class)->set($campus, [Offering::Preschool]);

        $this->assertTrue($effective->campusHasOverrides($campus));
        $this->assertSame([Offering::Preschool], $effective->forCampus($campus));

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Tuition]);
        $this->assertSame(
            [Offering::Preschool],
            $effective->forCampus($campus),
            'Campus overrides must not change when the organization offerings change.',
        );

        app(SetCampusOfferingOverrides::class)->clear($campus);

        $this->assertFalse($effective->campusHasOverrides($campus));
        $this->assertSame([Offering::Tuition], $effective->forCampus($campus));
    }

    public function test_organization_offering_changes_propagate_to_campuses_without_overrides(): void
    {
        $organization = Organization::factory()->create();
        $campus = School::factory()->create(['organization_id' => $organization->id]);
        $effective = app(EffectiveOfferings::class);

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Preschool]);
        $this->assertSame([Offering::Preschool], $effective->forCampus($campus));

        app(SetOrganizationOfferings::class)->set($organization, [Offering::Tuition, Offering::Enrichment]);
        $this->assertSame([Offering::Enrichment, Offering::Tuition], $effective->forCampus($campus));
    }

    public function test_tenant_caches_are_isolated_and_invalidated(): void
    {
        $first = Organization::factory()->create();
        $second = Organization::factory()->create();
        $firstCampus = School::factory()->create(['organization_id' => $first->id]);
        $secondCampus = School::factory()->create(['organization_id' => $second->id]);
        $effective = app(EffectiveOfferings::class);

        app(SetOrganizationOfferings::class)->set($first, [Offering::Preschool]);
        app(SetOrganizationOfferings::class)->set($second, [Offering::Tuition]);

        $this->assertSame([Offering::Preschool], $effective->forCampus($firstCampus));
        $this->assertSame([Offering::Tuition], $effective->forCampus($secondCampus));

        $this->assertTrue(Cache::has($effective->campusCacheKey($first->id, $firstCampus->id)));
        $this->assertTrue(Cache::has($effective->campusCacheKey($second->id, $secondCampus->id)));

        app(SetOrganizationOfferings::class)->set($first, [Offering::Daycare]);

        $this->assertFalse(Cache::has($effective->campusCacheKey($first->id, $firstCampus->id)));
        $this->assertTrue(Cache::has($effective->campusCacheKey($second->id, $secondCampus->id)));
        $this->assertSame([Offering::Daycare], $effective->forCampus($firstCampus));
        $this->assertSame([Offering::Tuition], $effective->forCampus($secondCampus));
    }

    public function test_organization_cannot_clear_every_offering(): void
    {
        $organization = Organization::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        app(SetOrganizationOfferings::class)->set($organization, []);
    }

    public function test_other_training_is_a_distinct_offering_value(): void
    {
        $organization = Organization::factory()->create();

        app(SetOrganizationOfferings::class)->set($organization, [Offering::OtherTraining]);

        $this->assertSame(
            [Offering::OtherTraining],
            app(EffectiveOfferings::class)->forOrganization($organization),
        );
        $this->assertSame(Offering::OtherTraining->programType()->value, 'enrichment');
    }

    public function test_empty_organization_offerings_stay_permissive_until_configured(): void
    {
        $organization = Organization::factory()->create();

        $this->assertSame(
            Offering::cases(),
            app(EffectiveOfferings::class)->forOrganization($organization),
        );
    }
}
