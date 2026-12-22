<?php

namespace App\Livewire;

use App\Actions\IdCard\SaveIdCardTemplate;
use App\Enums\IdCardOrientation;
use App\Enums\IdCardPattern;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\IdCardTemplate;
use App\Models\School;
use App\Services\IdCard\IdCardDesignCatalog;
use App\Services\IdCard\IdCardPreviewFace;
use App\Services\IdCard\SchoolLogoProcessor;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Campus default ID card design and colour overrides.
 */
class IdCardTemplateForm extends Component
{
    use DispatchesStatusNotifications;

    public string $designKey = 'portrait-campus';

    public string $orientation = 'portrait';

    public string $pattern = 'corners';

    public string $name = 'Default card';

    public string $primary = '';

    public string $secondary = '';

    public string $accent = '';

    public string $text = '';

    public string $background = '';

    public bool $showLogo = true;

    public string $removeLogoBackground = 'no';

    public bool $showBloodGroup = true;

    public bool $showAdmissionNumber = true;

    public bool $showRoleOrProgramme = true;

    public bool $showGuardianDetails = true;

    public bool $showAcademicYear = true;

    public string $backPhone = '';

    public string $backText = '';

    public function mount(IdCardDesignCatalog $designs): void
    {
        Gate::authorize('create', IdCardTemplate::class);

        $school = current_school();
        $template = IdCardTemplate::query()
            ->where('school_id', $school->id)
            ->where('is_default', true)
            ->first();

        if ($template !== null) {
            $this->fillFromTemplate($template, $designs);

            return;
        }

        $design = $designs->get($this->designKey);
        $this->orientation = $design['orientation']->value;
        $this->applyDesignColours($design['colours']);
        $this->backPhone = (string) ($school->phone ?? '');
        $this->backText = 'If found, please return to the campus office.';
    }

    public function selectDesign(string $designKey): void
    {
        $this->designKey = $designKey;
        $this->updatedDesignKey($designKey);
    }

    public function selectPattern(string $pattern): void
    {
        $choice = IdCardPattern::tryFrom($pattern);

        if ($choice === null) {
            return;
        }

        $this->pattern = $choice->value;
    }

    public function updatedDesignKey(string $value): void
    {
        $design = app(IdCardDesignCatalog::class)->get($value);
        $this->applyDesignColours($design['colours']);
    }

    public function updatedOrientation(string $value): void
    {
        $suffix = (string) preg_replace('/^(landscape|portrait)-/', '', $this->designKey);
        $candidate = $value.'-'.$suffix;
        $designs = app(IdCardDesignCatalog::class);

        if (in_array($candidate, $designs->keys(), true)) {
            $this->designKey = $candidate;
        }
    }

    public function save(SaveIdCardTemplate $save, IdCardDesignCatalog $designs): void
    {
        Gate::authorize('create', IdCardTemplate::class);

        $this->validate([
            'designKey' => ['required', 'in:'.implode(',', $designs->keys())],
            'orientation' => ['required', Rule::enum(IdCardOrientation::class)],
            'pattern' => ['required', Rule::enum(IdCardPattern::class)],
            'name' => ['required', 'string', 'max:120'],
            'primary' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'background' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'showLogo' => ['boolean'],
            'removeLogoBackground' => ['required', 'in:yes,no'],
            'showBloodGroup' => ['boolean'],
            'showAdmissionNumber' => ['boolean'],
            'showRoleOrProgramme' => ['boolean'],
            'showGuardianDetails' => ['boolean'],
            'showAcademicYear' => ['boolean'],
            'backPhone' => ['nullable', 'string', 'max:40'],
            'backText' => ['nullable', 'string', 'max:500'],
        ], [], [
            'designKey' => 'layout',
            'removeLogoBackground' => 'remove logo background',
            'backPhone' => 'back of card phone',
            'backText' => 'back of card text',
        ]);

        $design = $designs->get($this->designKey);
        $colours = [
            'primary' => $this->primary !== '' ? strtoupper($this->primary) : null,
            'secondary' => $this->secondary !== '' ? strtoupper($this->secondary) : null,
            'accent' => $this->accent !== '' ? strtoupper($this->accent) : null,
            'text' => $this->text !== '' ? strtoupper($this->text) : null,
            'background' => $this->background !== '' ? strtoupper($this->background) : null,
        ];

        $overrides = [];
        foreach ($colours as $key => $value) {
            if ($value !== null && strtoupper($design['colours'][$key]) !== $value) {
                $overrides[$key] = $value;
            }
        }

        $save->save(current_school(), [
            'design_key' => $this->designKey,
            'orientation' => $this->orientation,
            'pattern' => $this->pattern,
            'name' => $this->name,
            'colours' => $overrides === [] ? null : $overrides,
            'show_logo' => $this->showLogo,
            'remove_logo_background' => $this->removeLogoBackground === 'yes',
            'show_blood_group' => $this->showBloodGroup,
            'show_admission_number' => $this->showAdmissionNumber,
            'show_role_or_programme' => $this->showRoleOrProgramme,
            'show_guardian_details' => $this->showGuardianDetails,
            'show_academic_year' => $this->showAcademicYear,
            'back_phone' => $this->backPhone !== '' ? $this->backPhone : null,
            'back_text' => $this->backText !== '' ? $this->backText : null,
        ], auth()->user());

        $this->notify('The ID card template was saved.');
    }

    public function render(IdCardDesignCatalog $designs, SchoolLogoProcessor $logos, IdCardPreviewFace $previews): View
    {
        $school = current_school();
        $selected = $designs->get($this->designKey);
        $preview = $logos->preview($school->logo_path);
        $tileLogoSrc = $this->previewLogoSrc($school, $preview, processed: false);
        $heroLogoSrc = $this->previewLogoSrc($school, $preview, processed: $this->removeLogoBackground === 'yes');
        $tileOptions = $this->previewOptions($tileLogoSrc);
        $heroOptions = $this->previewOptions($heroLogoSrc);
        $currentColours = $this->currentColours();

        $designOptions = array_map(function (array $design) use ($previews, $school, $tileOptions, $currentColours): array {
            $useCurrentColours = $design['key'] === $this->designKey;
            $design['preview'] = $previews->build($school, [
                ...$tileOptions,
                'design_key' => $design['key'],
                'colours' => $useCurrentColours ? $currentColours : $design['colours'],
            ]);

            return $design;
        }, array_values(array_filter(
            $designs->all(),
            fn (array $design): bool => $design['orientation']->value === $this->orientation,
        )));

        $selectedPreview = $previews->build($school, [
            ...$heroOptions,
            'design_key' => $this->designKey,
            'colours' => $currentColours,
        ]);

        $patternPreviews = [];
        if ($selected['motif'] === 'campus') {
            foreach (IdCardPattern::cases() as $choice) {
                $patternPreviews[] = [
                    'value' => $choice->value,
                    'label' => $choice->label(),
                    'preview' => $previews->build($school, [
                        ...$heroOptions,
                        'design_key' => $this->designKey,
                        'pattern' => $choice->value,
                        'colours' => $currentColours,
                    ]),
                ];
            }
        }

        return view('livewire.id-card-template-form', [
            'designOptions' => $designOptions,
            'selectedLayout' => $selected['layout'],
            'selectedMotif' => $selected['motif'],
            'selectedPreview' => $selectedPreview,
            'patternPreviews' => $patternPreviews,
            'school' => $school,
            'hasSchoolLogo' => filled($school->logo_path),
            'logoPreview' => $preview,
        ]);
    }

    /**
     * @return array{
     *     orientation: string,
     *     pattern: string,
     *     show_logo: bool,
     *     show_blood_group: bool,
     *     show_admission_number: bool,
     *     show_role_or_programme: bool,
     *     show_guardian_details: bool,
     *     show_academic_year: bool,
     *     back_phone: string,
     *     back_text: string,
     *     logo_src: ?string
     * }
     */
    private function previewOptions(?string $logoSrc): array
    {
        return [
            'orientation' => $this->orientation,
            'pattern' => $this->pattern,
            'show_logo' => $this->showLogo,
            'show_blood_group' => $this->showBloodGroup,
            'show_admission_number' => $this->showAdmissionNumber,
            'show_role_or_programme' => $this->showRoleOrProgramme,
            'show_guardian_details' => $this->showGuardianDetails,
            'show_academic_year' => $this->showAcademicYear,
            'back_phone' => $this->backPhone,
            'back_text' => $this->backText,
            'logo_src' => $logoSrc,
        ];
    }

    /**
     * @return array{primary: string, secondary: string, accent: string, text: string, background: string}
     */
    private function currentColours(): array
    {
        return [
            'primary' => $this->primary,
            'secondary' => $this->secondary,
            'accent' => $this->accent,
            'text' => $this->text,
            'background' => $this->background,
        ];
    }

    /**
     * @param  array{original: ?string, processed: ?string}  $preview
     */
    private function previewLogoSrc(School $school, array $preview, bool $processed): ?string
    {
        if (!$this->showLogo || !filled($school->logo_path) || !Storage::disk('public')->exists($school->logo_path)) {
            return null;
        }

        if ($processed) {
            return $preview['processed'] ?? $preview['original'] ?? $school->logo_url;
        }

        return $school->logo_url;
    }

    private function fillFromTemplate(IdCardTemplate $template, IdCardDesignCatalog $designs): void
    {
        $this->designKey = $template->design_key;
        $this->orientation = $template->orientation->value;
        $this->pattern = ($template->pattern ?? IdCardPattern::Corners)->value;
        $this->name = $template->name;
        $design = $designs->get($template->design_key);
        $merged = array_merge($design['colours'], $template->colours ?? []);
        $this->applyDesignColours($merged);
        $this->showLogo = $template->show_logo ?? true;
        $this->removeLogoBackground = ($template->remove_logo_background ?? false) ? 'yes' : 'no';
        $this->showBloodGroup = $template->show_blood_group;
        $this->showAdmissionNumber = $template->show_admission_number;
        $this->showRoleOrProgramme = $template->show_role_or_programme;
        $this->showGuardianDetails = $template->show_guardian_details ?? true;
        $this->showAcademicYear = $template->show_academic_year ?? true;
        $this->backPhone = (string) ($template->back_phone ?? '');
        $this->backText = (string) ($template->back_text ?? '');
    }

    /**
     * @param  array{primary: string, secondary: string, accent: string, text: string, background: string}  $colours
     */
    private function applyDesignColours(array $colours): void
    {
        $this->primary = $colours['primary'];
        $this->secondary = $colours['secondary'];
        $this->accent = $colours['accent'];
        $this->text = $colours['text'];
        $this->background = $colours['background'];
    }
}
