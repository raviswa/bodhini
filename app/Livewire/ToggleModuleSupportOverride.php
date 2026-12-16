<?php

namespace App\Livewire;

use App\Actions\Modules\SetModuleSupportOverride;
use App\Enums\PlatformPermission;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Services\Authorization\SystemPermissionScope;
use App\Services\Modules\ModuleSupportOverride;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Platform support toggle: show modules the working campus offerings would hide.
 */
class ToggleModuleSupportOverride extends Component
{
    use DispatchesStatusNotifications;

    public bool $active = false;

    public function mount(ModuleSupportOverride $override, SystemPermissionScope $scope): void
    {
        abort_unless(
            $scope->allows(auth()->user(), PlatformPermission::ManagePlatform),
            404,
        );

        $this->active = $override->isActive();
    }

    public function updatedActive(bool $value, SetModuleSupportOverride $action): void
    {
        $action->set($value);

        $this->notify($value
            ? 'Support override is on. Hidden modules are visible for this session.'
            : 'Support override is off. The campus offerings apply again.');

        $this->dispatch('school-features-changed');
    }

    public function render(): View
    {
        return view('livewire.toggle-module-support-override');
    }
}
