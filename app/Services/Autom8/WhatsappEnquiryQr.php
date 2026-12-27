<?php

namespace App\Services\Autom8;

use App\Services\IdCard\CredentialQrCode;
use App\Services\ParentApi\ParentApiPhone;

/**
 * Build the WhatsApp click-to-chat Enquiry QR for one WABA display number.
 */
class WhatsappEnquiryQr
{
    public const PREFILL = 'Enquiry';

    public function __construct(
        private ParentApiPhone $phones,
        private CredentialQrCode $qrCodes,
    ) {}

    public function clickUrl(string $displayNumber): ?string
    {
        $digits = $this->digits($displayNumber);

        if ($digits === null) {
            return null;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode(self::PREFILL);
    }

    public function dataUri(string $displayNumber, int $size = 280): ?string
    {
        $url = $this->clickUrl($displayNumber);

        if ($url === null) {
            return null;
        }

        return $this->qrCodes->dataUri($url, $size);
    }

    public function digits(string $displayNumber): ?string
    {
        $normalized = $this->phones->normalize($displayNumber);
        $digits = ltrim($normalized, '+');

        if ($digits === '' || strlen($digits) < 10) {
            return null;
        }

        return $digits;
    }
}
