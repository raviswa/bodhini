<?php

namespace Tests\Feature;

use App\Actions\Autom8\SyncAutom8ChannelUsage;
use App\Models\Autom8ChannelUsageSnapshot;
use App\Models\Organization;
use App\Models\TenantWhatsappChannel;
use App\Services\Organizations\OrganizationAutom8UsageOverview;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Autom8UsagePhase7Test extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_usage_sync_stores_snapshot_for_dashboard(): void
    {
        $organization = Organization::factory()->create();
        $channel = TenantWhatsappChannel::factory()->forOrganization($organization)->connected()->create();

        app(SyncAutom8ChannelUsage::class)->syncChannel($channel, now()->subDays(30), now());

        $this->assertSame(1, Autom8ChannelUsageSnapshot::query()->count());

        $overview = app(OrganizationAutom8UsageOverview::class)->forOrganization($organization);

        $this->assertSame(3, $overview['totals']['marketing']);
        $this->assertSame(12, $overview['totals']['utility']);
    }
}
