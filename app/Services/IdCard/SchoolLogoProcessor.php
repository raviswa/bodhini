<?php

namespace App\Services\IdCard;

use Illuminate\Support\Facades\Storage;

/**
 * Prepare a campus logo for ID card printing.
 *
 * The original file is never rewritten. When asked, near-white padding is
 * removed and a circular emblem is masked onto a transparent PNG.
 */
class SchoolLogoProcessor
{
    private const BACKGROUND_TOLERANCE = 28;

    /**
     * @return array{original: ?string, processed: ?string}
     */
    public function preview(?string $path, string $disk = 'public'): array
    {
        $original = $this->originalDataUri($path, $disk);

        return [
            'original' => $original,
            'processed' => $this->dataUri($path, true, $disk),
        ];
    }

    public function dataUri(?string $path, bool $removeBackground, string $disk = 'public'): ?string
    {
        if ($path === null || $path === '' || !Storage::disk($disk)->exists($path)) {
            return null;
        }

        $bytes = Storage::disk($disk)->get($path);

        if (!is_string($bytes) || $bytes === '') {
            return null;
        }

        if (!$removeBackground) {
            $mime = Storage::disk($disk)->mimeType($path) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $processed = $this->removeBackground($bytes);

        if ($processed === null) {
            $mime = Storage::disk($disk)->mimeType($path) ?: 'image/png';

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        return 'data:image/png;base64,'.base64_encode($processed);
    }

    public function originalDataUri(?string $path, string $disk = 'public'): ?string
    {
        return $this->dataUri($path, false, $disk);
    }

    public function removeBackground(string $bytes): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($bytes);

        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);

        if ($width < 8 || $height < 8) {
            imagedestroy($source);

            return null;
        }

        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $width, $height, $transparent);

        $background = $this->cornerBackground($source, $width, $height);
        $minX = $width;
        $minY = $height;
        $maxX = 0;
        $maxY = 0;
        $kept = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = $this->pixel($source, $x, $y);

                if ($rgba['alpha'] >= 120 || $this->matchesBackground($rgba, $background)) {
                    continue;
                }

                $colour = imagecolorallocatealpha($canvas, $rgba['red'], $rgba['green'], $rgba['blue'], $rgba['alpha']);
                imagesetpixel($canvas, $x, $y, $colour);
                $kept++;
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }

        imagedestroy($source);

        if ($kept === 0 || $maxX < $minX || $maxY < $minY) {
            imagedestroy($canvas);

            return null;
        }

        $cropWidth = $maxX - $minX + 1;
        $cropHeight = $maxY - $minY + 1;
        $cropped = imagecreatetruecolor($cropWidth, $cropHeight);
        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        $cropTransparent = imagecolorallocatealpha($cropped, 0, 0, 0, 127);
        imagefilledrectangle($cropped, 0, 0, $cropWidth, $cropHeight, $cropTransparent);
        imagecopy($cropped, $canvas, 0, 0, $minX, $minY, $cropWidth, $cropHeight);
        imagedestroy($canvas);

        if ($this->looksCircular($cropped, $cropWidth, $cropHeight)) {
            $this->applyCircularMask($cropped, $cropWidth, $cropHeight);
        }

        ob_start();
        imagepng($cropped);
        $png = ob_get_clean();
        imagedestroy($cropped);

        return is_string($png) && $png !== '' ? $png : null;
    }

    /**
     * @return array{red: int, green: int, blue: int}
     */
    private function cornerBackground(\GdImage $image, int $width, int $height): array
    {
        $samples = [
            $this->pixel($image, 0, 0),
            $this->pixel($image, $width - 1, 0),
            $this->pixel($image, 0, $height - 1),
            $this->pixel($image, $width - 1, $height - 1),
        ];

        $red = 0;
        $green = 0;
        $blue = 0;

        foreach ($samples as $sample) {
            $red += $sample['red'];
            $green += $sample['green'];
            $blue += $sample['blue'];
        }

        return [
            'red' => (int) round($red / 4),
            'green' => (int) round($green / 4),
            'blue' => (int) round($blue / 4),
        ];
    }

    /**
     * @return array{red: int, green: int, blue: int, alpha: int}
     */
    private function pixel(\GdImage $image, int $x, int $y): array
    {
        $colour = imagecolorat($image, $x, $y);
        $alpha = ($colour & 0x7F000000) >> 24;

        if (imageistruecolor($image)) {
            return [
                'red' => ($colour >> 16) & 0xFF,
                'green' => ($colour >> 8) & 0xFF,
                'blue' => $colour & 0xFF,
                'alpha' => $alpha,
            ];
        }

        $rgba = imagecolorsforindex($image, $colour);

        return [
            'red' => $rgba['red'],
            'green' => $rgba['green'],
            'blue' => $rgba['blue'],
            'alpha' => $rgba['alpha'],
        ];
    }

    /**
     * @param  array{red: int, green: int, blue: int, alpha: int}  $pixel
     * @param  array{red: int, green: int, blue: int}  $background
     */
    private function matchesBackground(array $pixel, array $background): bool
    {
        $nearWhite = $pixel['red'] >= 245 && $pixel['green'] >= 245 && $pixel['blue'] >= 245;
        $distance = abs($pixel['red'] - $background['red'])
            + abs($pixel['green'] - $background['green'])
            + abs($pixel['blue'] - $background['blue']);

        return $nearWhite || $distance <= self::BACKGROUND_TOLERANCE;
    }

    private function looksCircular(\GdImage $image, int $width, int $height): bool
    {
        $ratio = $width / max($height, 1);

        if ($ratio < 0.88 || $ratio > 1.12) {
            return false;
        }

        $corners = [
            $this->pixel($image, 0, 0),
            $this->pixel($image, $width - 1, 0),
            $this->pixel($image, 0, $height - 1),
            $this->pixel($image, $width - 1, $height - 1),
        ];

        $transparentCorners = 0;

        foreach ($corners as $corner) {
            if ($corner['alpha'] >= 100) {
                $transparentCorners++;
            }
        }

        return $transparentCorners >= 3;
    }

    private function applyCircularMask(\GdImage $image, int $width, int $height): void
    {
        $centreX = ($width - 1) / 2;
        $centreY = ($height - 1) / 2;
        $radius = min($width, $height) / 2;
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $dx = $x - $centreX;
                $dy = $y - $centreY;

                if (($dx * $dx) + ($dy * $dy) > ($radius * $radius)) {
                    imagesetpixel($image, $x, $y, $transparent);
                }
            }
        }
    }
}
