<?php

namespace App\Services\IdCard;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Render credential QR payloads as SVG (embeddable in Dompdf / Blade).
 */
class CredentialQrCode
{
    public function svg(string $payload, int $size = 220): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($payload);
    }

    /**
     * Data URI for inline image tags.
     */
    public function dataUri(string $payload, int $size = 220): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->svg($payload, $size));
    }
}
