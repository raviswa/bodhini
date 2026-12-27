<?php

namespace Tests\Feature;

use App\Actions\Autom8\EnqueueAutom8PartnerEvent;
use App\Actions\Autom8\RecordGuardianMarketingConsent;
use App\Actions\Autom8\SyncAutom8MarketingAudience;
use App\Actions\Identity\ChangeGuardianLink;
use App\Contracts\Autom8\Autom8Client;
use App\Exceptions\Autom8SendBlockedException;
use App\Models\Organization;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\FakeAutom8Client;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Autom8MarketingPhase6Test extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_sync_marketing_audience_replaces_opted_in_contacts(): void
    {
        $school = $this->workingSchool();
        $organization = $school->organization ?? Organization::factory()->create();
        if ($school->organization_id === null) {
            $school->update(['organization_id' => $organization->id]);
        }

        school_context()->set($school, remember: false);

        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create([
            'school_id' => $school->id,
            'campus_key' => $school->public_id,
            'marketing_module_enabled' => true,
        ]);

        $enrollment = StudentRecord::factory()->create(['school_id' => $school->id]);
        $guardian = User::factory()->create(['phone' => '+919911199988']);
        $guardian->assignRole('parent');
        $guardian->parentRecord()->create(['user_id' => $guardian->id]);
        app(ChangeGuardianLink::class)->link($guardian, $enrollment->user, $this->memberOf($school));

        app(RecordGuardianMarketingConsent::class)->recordOptIn($organization, $guardian->phone, 'portal');

        $audience = app(SyncAutom8MarketingAudience::class)->sync($organization, $channel, $school);

        $this->assertSame(1, $audience->last_contact_count);

        $fake = app(Autom8Client::class);
        $this->assertInstanceOf(FakeAutom8Client::class, $fake);
        $this->assertCount(1, $fake->audiencesById);
    }

    public function test_marketing_outbound_requires_consent(): void
    {
        $channel = TenantWhatsappChannel::factory()->connected()->create();

        $this->expectException(Autom8SendBlockedException::class);

        app(EnqueueAutom8PartnerEvent::class)->enqueue(
            $channel,
            'announcement_broadcast',
            'en',
            '+919876543210',
            $channel->campus_key,
            ['guardian_name' => 'A', 'headline' => 'Hi', 'body' => 'There'],
            categoryIntent: 'marketing',
        );
    }
}
