<?php

namespace Tests\Feature;

use App\Services\Autom8\HttpAutom8PartnerClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class HttpAutom8PartnerClientTest extends TestCase
{
    public function test_connect_session_request_uses_a_short_timeout(): void
    {
        $this->configurePartnerSigning();

        Http::fake([
            'https://api.autom8.works/v1/partner/connect-sessions' => Http::response([
                'connect_session_id' => 'sess-1',
                'expires_at' => now()->addMinutes(10)->toIso8601String(),
                'connect_url' => 'https://app.autom8.works/connect/whatsapp/sess-1',
            ], 201),
        ]);

        $session = app(HttpAutom8PartnerClient::class)->createConnectSession(
            '{"external_org_id":"org-1"}',
            'idem-1',
            'corr-1',
        );

        $this->assertSame('sess-1', $session['connect_session_id']);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.autom8.works/v1/partner/connect-sessions';
        });
    }

    public function test_connection_lookup_failure_is_reported(): void
    {
        $this->configurePartnerSigning();

        Http::fake([
            'https://api.autom8.works/v1/partner/connections/org-1' => Http::response(['error' => 'unavailable'], 503),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Autom8 connection lookup failed: 503');

        app(HttpAutom8PartnerClient::class)->getConnection('org-1', 'corr-2');
    }

    private function configurePartnerSigning(): void
    {
        config([
            'autom8.api_base_url' => 'https://api.autom8.works',
            'autom8.partner_key_id' => 'bodhini-contract-fixture-1',
            'autom8.partner_private_key_seed_hex' => '5f9d0afb731429c1495b480b04e425a6ab35d03f5e545c90ed53f59e23a2bebf',
        ]);
    }
}
