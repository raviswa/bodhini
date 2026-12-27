<?php

namespace Tests\Feature;

use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Services\Autom8\Autom8MarketingConsentChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardianMarketingConsentCheckerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_consent_record_is_not_treated_as_opted_in(): void
    {
        $organization = Organization::factory()->create();
        $checker = app(Autom8MarketingConsentChecker::class);

        $this->assertFalse($checker->hasMarketingOptIn($organization->id, '+919911199900'));
        $this->assertFalse($checker->isOptedOut($organization->id, '+919911199900'));
    }

    public function test_a_blank_consent_row_stays_unknown_and_cannot_receive_marketing(): void
    {
        $organization = Organization::factory()->create();
        $consent = GuardianMarketingConsent::query()->create([
            'organization_id' => $organization->id,
            'phone_e164' => '+919911199901',
            'opted_in_at' => null,
            'opted_out_at' => null,
        ]);

        $this->assertSame('unknown', $consent->marketingStatus());
        $this->assertFalse(app(Autom8MarketingConsentChecker::class)->hasMarketingOptIn(
            $organization->id,
            '+919911199901',
        ));
    }
}
