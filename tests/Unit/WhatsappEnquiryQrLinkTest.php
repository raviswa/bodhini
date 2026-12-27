<?php

namespace Tests\Unit;

use App\Services\Autom8\WhatsappEnquiryQr;
use App\Services\IdCard\CredentialQrCode;
use App\Services\ParentApi\ParentApiPhone;
use PHPUnit\Framework\TestCase;

class WhatsappEnquiryQrLinkTest extends TestCase
{
    public function test_enquiry_qr_opens_whatsapp_with_enquiry_prefill(): void
    {
        $qr = new WhatsappEnquiryQr(new ParentApiPhone, new CredentialQrCode);

        $this->assertSame(
            'https://wa.me/919789641413?text=Enquiry',
            $qr->clickUrl('+91 97896 41413'),
        );
        $this->assertSame('919789641413', $qr->digits('9789641413'));
        $this->assertNull($qr->clickUrl('123'));
    }

    public function test_enquiry_qr_png_is_a_data_uri(): void
    {
        $qr = new WhatsappEnquiryQr(new ParentApiPhone, new CredentialQrCode);
        $dataUri = $qr->dataUri('+919789641413');

        $this->assertNotNull($dataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
    }
}
