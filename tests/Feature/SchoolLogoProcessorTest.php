<?php

namespace Tests\Feature;

use App\Services\IdCard\SchoolLogoProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolLogoProcessorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_trims_white_padding_and_keeps_the_original_file(): void
    {
        Storage::fake('public');

        $original = $this->logoWithWhitePadding();
        Storage::disk('public')->put('schools/logo.png', $original);

        $processor = app(SchoolLogoProcessor::class);
        $processed = $processor->removeBackground($original);

        $this->assertNotNull($processed);
        $this->assertSame($original, Storage::disk('public')->get('schools/logo.png'));

        $image = imagecreatefromstring((string) $processed);
        $this->assertNotFalse($image);

        $width = imagesx($image);
        $height = imagesy($image);
        $this->assertLessThan(80, $width);
        $this->assertLessThan(80, $height);

        $corner = imagecolorat($image, 0, 0);
        $centre = imagecolorat($image, (int) ($width / 2), (int) ($height / 2));
        $cornerAlpha = ($corner & 0x7F000000) >> 24;
        $centreRed = ($centre >> 16) & 0xFF;
        $centreGreen = ($centre >> 8) & 0xFF;
        $centreBlue = $centre & 0xFF;

        $this->assertGreaterThan(100, $cornerAlpha);
        $this->assertGreaterThan(180, $centreRed);
        $this->assertGreaterThan(160, $centreGreen);
        $this->assertLessThan(80, $centreBlue);

        imagedestroy($image);

        $dataUri = $processor->dataUri('schools/logo.png', true);
        $this->assertNotNull($dataUri);
        $this->assertStringStartsWith('data:image/png;base64,', $dataUri);
    }

    private function logoWithWhitePadding(): string
    {
        $image = imagecreatetruecolor(80, 80);
        $white = imagecolorallocate($image, 255, 255, 255);
        $yellow = imagecolorallocate($image, 245, 196, 48);
        imagefilledrectangle($image, 0, 0, 79, 79, $white);
        imagefilledellipse($image, 40, 40, 48, 48, $yellow);

        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        imagedestroy($image);

        $this->assertIsString($bytes);

        return $bytes;
    }
}
