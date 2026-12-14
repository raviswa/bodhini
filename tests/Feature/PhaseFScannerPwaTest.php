<?php

namespace Tests\Feature;

use App\Enums\Feature;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFScannerPwaTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_scanner_pwa_requires_scan_permission(): void
    {
        features()->enable(Feature::Attendance);
        $this->authorized_user([]);

        $this->get(route('scanner.app'))->assertForbidden();
    }

    public function test_scanner_pwa_renders_for_staff_with_manifest(): void
    {
        features()->enable(Feature::Attendance);
        $this->authorized_user(['scan attendance']);

        $this->get(route('scanner.app'))
            ->assertOk()
            ->assertSee('Bodhini scanner')
            ->assertSee('scanner-manifest.webmanifest', false);
    }
}