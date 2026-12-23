<?php

namespace App\Services\IdCard;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use RuntimeException;

/**
 * Render credential QR payloads for Dompdf and Blade.
 *
 * Dompdf does not paint SVG images on these cards, so printed cards use a PNG.
 */
class CredentialQrCode
{
    /**
     * Data URI for inline image tags.
     */
    public function dataUri(string $payload, int $size = 220): string
    {
        return 'data:image/png;base64,'.base64_encode($this->png($payload, $size));
    }

    public function png(string $payload, int $size = 220): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('The GD extension is required to print ID card QR codes.');
        }

        $matrix = Encoder::encode($payload, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $modules = $matrix->getWidth();
        $quietZone = 4;
        $scale = max(1, intdiv($size, $modules + ($quietZone * 2)));
        $imageSize = ($modules + ($quietZone * 2)) * $scale;
        $image = imagecreatetruecolor($imageSize, $imageSize);

        if ($image === false) {
            throw new RuntimeException('The ID card QR code could not be created.');
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $imageSize, $imageSize, $white);

        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                $left = ($x + $quietZone) * $scale;
                $top = ($y + $quietZone) * $scale;
                imagefilledrectangle($image, $left, $top, $left + $scale - 1, $top + $scale - 1, $black);
            }
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();

        if (!is_string($png) || $png === '') {
            throw new RuntimeException('The ID card QR code could not be encoded.');
        }

        return $png;
    }
}
