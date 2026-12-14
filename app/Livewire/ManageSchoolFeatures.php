<?php

namespace App\Livewire;

use App\Enums\Feature;
use App\Enums\PortalArea;
use App\Enums\ProgramType;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Services\Feature\FeatureManager;
use App\Services\Portal\PortalAccess;
use App\Services\Programmes\ProgrammeTypeAvailability;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Turn the optional tools of the working school on or off.
 *
 * Each switch saves straight away. Turning a tool off hides it and closes
 * its pages; nothing is deleted.
 */
class ManageSchoolFeatures extends Component
{
    use DispatchesStatusNotifications;

    /** @var array<string, bool> */
    public array $enabled = [];

    /**
     * Which family pages the campus shows, keyed by portal area.
     *
     * @var array<string, bool>
     */
    public array $portalAreas = [];

    /**
     * Which programme kinds the campus may run, keyed by ProgramType value.
     *
     * @var array<string, bool>
     */
    public array $programmeTypes = [];

    public function mount(FeatureManager $features, ProgrammeTypeAvailability $programmeTypes): void
    {
        Gate::authorize('update', current_school());

        $this->enabled = $features->all();
        $this->portalAreas = $this->currentPortalAreas($features);
        $this->programmeTypes = $this->currentProgrammeTypes($programmeTypes);
    }

    /**
     * Show or hide one family page, keeping the choices for the others.
     */
    public function updatedPortalAreas(mixed $value, string $key): void
    {
        Gate::authorize('update', current_school());

        $features = app(FeatureManager::class);
        $area = PortalArea::tryFrom($key);

        if ($area === null || $features->disabled(Feature::Portal)) {
            $this->portalAreas = $this->currentPortalAreas($features);

            return;
        }

        $isShown = (bool) $value;
        $choices = array_merge($this->currentPortalAreas($features), [$area->value => $isShown]);
        $features->enable(Feature::Portal, actor: auth()->user(), config: $choices);
        $this->portalAreas = $choices;

        $this->notify($area->label().($isShown ? ' is shown to families.' : ' is hidden from families.'));
    }

    public function updatedEnabled(mixed $value, string $key): void
    {
        Gate::authorize('update', current_school());

        $feature = Feature::tryFrom($key);

        if ($feature === null) {
            unset($this->enabled[$key]);

            return;
        }

        $isOn = (bool) $value;
        $features = app(FeatureManager::class);
        $isOn ? $features->enable($feature, actor: auth()->user()) : $features->disable($feature, actor: auth()->user());
        $this->enabled[$key] = $isOn;

        $this->dispatch('school-features-changed');
        $this->notify($feature->label().($isOn ? ' turned on.' : ' turned off.'));
    }

    /**
     * Show or hide one programme kind while Programmes is on.
     */
    public function updatedProgrammeTypes(mixed $value, string $key): void
    {
        Gate::authorize('update', current_school());

        $features = app(FeatureManager::class);
        $availability = app(ProgrammeTypeAvailability::class);
        $type = ProgramType::tryFrom($key);

        if ($type === null || $features->disabled(Feature::Programmes)) {
            $this->programmeTypes = $this->currentProgrammeTypes($availability);

            return;
        }

        $choices = array_merge($this->currentProgrammeTypes($availability), [$type->value => (bool) $value]);
        $enabledValues = array_keys(array_filter($choices));

        if ($enabledValues === []) {
            $this->programmeTypes[$type->value] = true;
            $this->notify('Keep at least one programme kind on.', 'danger');

            return;
        }

        $features->enable(
            Feature::Programmes,
            actor: auth()->user(),
            config: $availability->configFromValues($enabledValues),
        );
        $this->programmeTypes = $choices;
        $this->dispatch('school-features-changed');
        $this->notify($type->label().((bool) $value ? ' programmes are available.' : ' programmes are hidden.'));
    }

    public function render(): View
    {
        return view('livewire.manage-school-features', [
            'groups' => Feature::grouped(),
            'areas' => PortalArea::cases(),
            'areaNeeds' => PortalAccess::AREA_FEATURES,
            'programmeTypeCases' => ProgramType::cases(),
        ]);
    }

    /**
     * Read whether each family page is shown. A page nobody chose is shown.
     *
     * @return array<string, bool>
     */
    private function currentPortalAreas(FeatureManager $features): array
    {
        $areas = [];

        foreach (PortalArea::cases() as $area) {
            $areas[$area->value] = (bool) $features->config(Feature::Portal, $area->value, true);
        }

        return $areas;
    }

    /**
     * @return array<string, bool>
     */
    private function currentProgrammeTypes(ProgrammeTypeAvailability $availability): array
    {
        $enabled = $availability->enabledTypes();
        $types = [];

        foreach (ProgramType::cases() as $type) {
            $types[$type->value] = in_array($type, $enabled, true);
        }

        return $types;
    }
}
