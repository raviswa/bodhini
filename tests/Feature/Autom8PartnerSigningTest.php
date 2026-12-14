<?php

namespace Tests\Feature;

use App\Services\Autom8\Autom8PartnerCanonicalRequest;
use Tests\TestCase;

class Autom8PartnerSigningTest extends TestCase
{
    public function test_connect_session_request_matches_contract_signing_vector(): void
    {
        $fixture = json_decode(
            (string) file_get_contents(base_path('docs/contracts/bodhini/v1/fixtures/signing-vector.json')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        config([
            'autom8.partner_key_id' => $fixture['ed25519']['kid'],
            'autom8.partner_private_key_seed_hex' => $fixture['ed25519']['private_key_seed_hex'],
        ]);

        $body = $fixture['ed25519']['body'];
        $canonical = app(Autom8PartnerCanonicalRequest::class)->build(
            $fixture['ed25519']['timestamp'],
            $fixture['ed25519']['method'],
            $fixture['ed25519']['path'],
            $body,
        );

        $this->assertSame($fixture['ed25519']['canonical'], $canonical);
        $this->assertSame($fixture['ed25519']['body_sha256_hex'], hash('sha256', $body));

        $seed = sodium_hex2bin($fixture['ed25519']['private_key_seed_hex']);
        $secretKey = sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($seed));
        $signatureBytes = sodium_crypto_sign_detached($canonical, $secretKey);

        $this->assertSame($fixture['ed25519']['signature_base64'], base64_encode($signatureBytes));
    }
}
