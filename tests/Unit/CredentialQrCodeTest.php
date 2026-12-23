<?php

namespace Tests\Unit;

use App\Services\IdCard\CredentialQrCode;
use Tests\TestCase;

class CredentialQrCodeTest extends TestCase
{
    public function test_printed_qr_codes_are_png_data_uris(): void
    {
        $dataUri = app(CredentialQrCode::class)->dataUri('https://example.test/c/sample-token');

        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);

        $png = base64_decode(substr($dataUri, strlen('data:image/png;base64,')), true);

        $this->assertNotFalse($png);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));

        $image = imagecreatefromstring($png);

        $this->assertNotFalse($image);
        $this->assertGreaterThan(40, imagesx($image));
        $this->assertSame(imagesx($image), imagesy($image));
    }
}
