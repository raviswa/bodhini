<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Warm Sunrise repaints April's tokens from the application stylesheet.
 * The package palette stays untouched, so an April upgrade can still be told
 * apart from this theme.
 */
class WarmSunriseThemeTest extends TestCase
{
    public function test_april_keeps_the_palette_it_shipped_with(): void
    {
        $april = $this->read('vendor/yungifez/april-ui/resources/css/april.css');

        $this->assertStringContainsString('--background: 105 20% 93%;', $april);
        $this->assertStringContainsString('--primary: 28 38% 74%;', $april);
        $this->assertStringContainsString('--primary: 28 50% 22%;', $april);
    }

    public function test_the_light_portal_uses_cream_surfaces_and_a_teal_fill(): void
    {
        $light = $this->themeBlock('html:root');

        $this->assertStringContainsString('--background: 36 100% 98%;', $light);
        $this->assertStringContainsString('--foreground: 210 24% 16%;', $light);
        $this->assertStringContainsString('--card: 0 0% 100%;', $light);
        $this->assertStringContainsString('--primary: 181 84% 26%;', $light);
        $this->assertStringContainsString('--primary-foreground: 0 0% 100%;', $light);
        $this->assertStringContainsString('--accent: 37 90% 56%;', $light);
        $this->assertStringContainsString('--accent-foreground: 210 24% 16%;', $light);
        $this->assertStringContainsString('--brand-ink: 181 84% 26%;', $light);
        $this->assertStringContainsString('--radius: 0.875rem;', $light);
    }

    public function test_the_dark_portal_keeps_white_labels_on_the_teal_fill(): void
    {
        $dark = $this->themeBlock('html.dark');

        $this->assertStringContainsString('--background: 30 12% 8%;', $dark);
        $this->assertStringContainsString('--primary: 181 84% 26%;', $dark);
        $this->assertStringContainsString('--primary-foreground: 0 0% 100%;', $dark);
        $this->assertStringContainsString('--brand-ink: 181 55% 55%;', $dark);
    }

    public function test_page_text_does_not_reuse_the_white_button_label(): void
    {
        $css = $this->read('resources/css/app.css');

        $this->assertStringContainsString('a.text-primary-foreground:not(.bg-primary)', $css);
        $this->assertStringContainsString('color: hsl(var(--brand-ink));', $css);
    }

    private function themeBlock(string $selector): string
    {
        $css = $this->read('resources/css/app.css');
        $position = strpos($css, $selector.' {');

        $this->assertNotFalse($position, "The {$selector} theme block is missing.");

        return substr($css, $position, strpos($css, '}', $position) - $position);
    }

    private function read(string $relativePath): string
    {
        $path = dirname(__DIR__, 2).'/'.$relativePath;
        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
