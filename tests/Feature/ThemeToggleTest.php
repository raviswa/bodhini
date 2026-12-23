<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\Feature;
use App\Enums\SchoolAppearance;
use App\Livewire\SchoolAppearance as SchoolAppearanceComponent;
use App\Models\AuditEvent;
use App\Models\School;
use App\Traits\FeatureTestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class ThemeToggleTest extends TestCase
{
    use FeatureTestTrait;
    use RefreshDatabase;

    public function test_header_does_not_offer_a_personal_theme_choice(): void
    {
        $header = file_get_contents(resource_path('views/livewire/layouts/header.blade.php'));

        $this->assertIsString($header);
        $this->assertStringNotContainsString("setTheme('light')", $header);
        $this->assertStringNotContainsString("setTheme('dark')", $header);
        $this->assertStringNotContainsString("setTheme('system')", $header);
        $this->assertStringNotContainsString('setAprilTheme', $header);
    }

    public function test_layouts_pick_the_theme_before_the_stylesheet_loads(): void
    {
        foreach (['views/layouts/app.blade.php', 'views/layouts/guest.blade.php'] as $layout) {
            $markup = file_get_contents(resource_path($layout));

            $this->assertIsString($markup);
            $this->assertStringContainsString('<x-partials.theme-script />', $markup);
            $this->assertLessThan(
                strpos($markup, "@vite('resources/css/app.css')"),
                strpos($markup, '<x-partials.theme-script />'),
                "{$layout} must set the theme before it loads the stylesheet."
            );
        }
    }

    public function test_the_theme_script_applies_the_school_theme_without_waiting_for_the_bundle(): void
    {
        $script = $this->blade('<x-partials.theme-script />');

        $script->assertSee("classList.toggle('dark'", false);
        $script->assertSee('var theme = "dark";', false);
        $script->assertDontSee("localStorage.getItem('theme')", false);
        $script->assertDontSee('type="module"', false);
        $script->assertDontSee('defer', false);
    }

    public function test_application_bundle_exposes_the_theme_handler(): void
    {
        $appJs = file_get_contents(resource_path('js/app.js'));

        $this->assertIsString($appJs);
        $this->assertStringContainsString('function setTheme(theme)', $appJs);
        $this->assertStringContainsString('window.setTheme = setTheme;', $appJs);
        $this->assertStringContainsString('document.addEventListener("livewire:navigated"', $appJs);
        $this->assertStringContainsString('school-appearance-saved', $appJs);
        $this->assertStringNotContainsString('localStorage.getItem("theme")', $appJs);
    }

    public function test_the_application_favicon_has_a_deployable_default(): void
    {
        $this->assertSame('img/logo/logo.png', config('app.favicon'));
        $this->assertFileExists(public_path(config('app.favicon')));
    }

    public function test_standalone_primary_text_uses_the_foreground_token(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            $markup = file_get_contents($view->getPathname());

            $this->assertIsString($markup);
            $this->assertDoesNotMatchRegularExpression(
                '/(?<![A-Za-z0-9_-])text-primary(?!-foreground)/',
                $markup,
                "{$view->getRelativePathname()} must use text-primary-foreground for standalone primary text."
            );
        }
    }

    public function test_schools_start_on_the_dark_theme(): void
    {
        $school = $this->workingSchool()->fresh();

        $this->assertSame(SchoolAppearance::Dark, $school->chosenAppearance());

        $this->get(route('login'))
            ->assertSuccessful()
            ->assertSee('data-school-theme="dark"', false)
            ->assertSee('var theme = "dark";', false);
    }

    public function test_a_school_can_choose_the_light_theme_for_the_whole_app(): void
    {
        $school = $this->workingSchool();

        $this->authorized_user(['manage school settings'], $school)
            ->get(route('schools.settings'))
            ->assertSuccessful()
            ->assertSee('App appearance')
            ->assertSee('Everyone at this school sees the theme you choose.');

        Livewire::test(SchoolAppearanceComponent::class)
            ->assertSet('appearance', 'dark')
            ->set('appearance', 'light')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('school-appearance-saved', appearance: 'light');

        $this->assertSame(SchoolAppearance::Light, $school->fresh()->chosenAppearance());
        $this->assertTrue(AuditEvent::query()->where('action', AuditAction::SchoolAppearanceSaved)->exists());

        school_context()->set($school->fresh(), remember: false);

        $this->get(route('schools.settings'))
            ->assertSuccessful()
            ->assertSee('data-school-theme="light"', false)
            ->assertSee('var theme = "light";', false)
            ->assertDontSee('var theme = "dark";', false);

        Livewire::test(SchoolAppearanceComponent::class)
            ->assertSet('appearance', 'light')
            ->set('appearance', 'dark')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(SchoolAppearance::Dark, $school->fresh()->chosenAppearance());
    }

    public function test_an_unknown_appearance_is_refused(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user(['manage school settings'], $school);

        Livewire::test(SchoolAppearanceComponent::class)
            ->set('appearance', 'system')
            ->call('save')
            ->assertHasErrors(['appearance']);

        $this->assertSame(SchoolAppearance::Dark, $school->fresh()->chosenAppearance());
    }

    public function test_someone_who_cannot_update_the_school_cannot_change_its_appearance(): void
    {
        $school = $this->workingSchool();
        $this->authorized_user([], $school);

        Livewire::test(SchoolAppearanceComponent::class)->assertForbidden();

        $this->assertSame(SchoolAppearance::Dark, $school->fresh()->chosenAppearance());
    }

    public function test_each_school_keeps_its_own_appearance(): void
    {
        $school = $this->workingSchool();
        $other = School::factory()->create(['appearance' => SchoolAppearance::Light]);

        $school->update(['appearance' => SchoolAppearance::Dark]);

        school_context()->set($other->fresh(), remember: false);
        $this->assertSame(SchoolAppearance::Light, school_appearance());

        request()->attributes->remove('school_appearance');
        school_context()->set($school->fresh(), remember: false);
        $this->assertSame(SchoolAppearance::Dark, school_appearance());
    }

    public function test_guest_pages_use_the_school_appearance_when_no_school_is_current(): void
    {
        $school = $this->workingSchool();
        $school->update(['appearance' => SchoolAppearance::Light]);
        school_context()->forget();

        $this->get(route('login'))
            ->assertSuccessful()
            ->assertSee('data-school-theme="light"', false)
            ->assertSee('var theme = "light";', false);
    }

    public function test_parent_and_scanner_apps_follow_the_school_appearance(): void
    {
        $school = $this->workingSchool();
        $school->update(['appearance' => SchoolAppearance::Light]);
        school_context()->set($school->fresh(), remember: false);

        $this->get(route('parent.app'))
            ->assertSuccessful()
            ->assertSee('data-school-theme="light"', false);

        request()->attributes->remove('school_appearance');
        features()->enable(Feature::Attendance);
        $this->authorized_user(['scan attendance'], $school);

        $this->get(route('scanner.app'))
            ->assertSuccessful()
            ->assertSee('data-school-theme="light"', false);

        foreach (['views/parent/pwa.blade.php', 'views/scanner/pwa.blade.php', 'views/parent/child-edit-link.blade.php', 'views/parent/link-done.blade.php', 'views/pages/credentials/show.blade.php', 'views/pages/credentials/invalid.blade.php'] as $layout) {
            $markup = file_get_contents(resource_path($layout));

            $this->assertIsString($markup);
            $this->assertStringContainsString('<x-partials.theme-script />', $markup);
            $this->assertStringContainsString('data-school-theme=', $markup);
        }

        foreach (['css/parent-pwa.css', 'css/scanner-pwa.css'] as $stylesheet) {
            $css = file_get_contents(resource_path($stylesheet));

            $this->assertIsString($css);
            $this->assertStringContainsString('html:not(.dark) .bg-slate-900', $css);
        }
    }

    public function test_print_layouts_stay_on_paper_colours(): void
    {
        foreach (['views/layouts/print.blade.php', 'views/prints/id-cards/sheet.blade.php'] as $layout) {
            $markup = file_get_contents(resource_path($layout));

            $this->assertIsString($markup);
            $this->assertStringNotContainsString('theme-script', $markup);
        }
    }
}
