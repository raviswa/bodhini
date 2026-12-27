<?php

namespace Tests\Unit;

use App\Models\GuardianMarketingConsent;
use PHPUnit\Framework\TestCase;

class GuardianMarketingConsentUnknownTest extends TestCase
{
    public function test_unmatched_or_blank_consent_stays_unknown(): void
    {
        $blank = new GuardianMarketingConsent([
            'opted_in_at' => null,
            'opted_out_at' => null,
        ]);

        $this->assertSame('unknown', $blank->marketingStatus());
        $this->assertFalse($blank->hasMarketingOptIn());
    }
}
