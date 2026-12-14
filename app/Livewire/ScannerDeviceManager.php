<?php

namespace App\Livewire;

use App\Actions\Scanner\RegisterScannerDevice;
use App\Actions\Scanner\RevokeScannerDevice;
use App\Enums\Feature;
use App\Enums\ScannerDeviceStatus;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\ScannerDevice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Register and revoke campus scanner devices; show the API token once.
 */
class ScannerDeviceManager extends Component
{
    use DispatchesStatusNotifications;

    public string $name = '';

    public string $deviceUuid = '';

    public string $platform = 'android';

    public ?string $plaintextToken = null;

    public function mount(): void
    {
        abort_unless(features()->enabled(Feature::Attendance), 404);
        Gate::authorize('scan attendance');

        $this->deviceUuid = (string) Str::uuid();
    }

    public function register(RegisterScannerDevice $register): void
    {
        Gate::authorize('scan attendance');

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'deviceUuid' => ['required', 'string', 'max:80'],
            'platform' => ['nullable', 'string', 'max:20'],
        ]);

        $result = $register->register(current_school(), auth()->user(), [
            'name' => $this->name,
            'device_uuid' => $this->deviceUuid,
            'platform' => $this->platform !== '' ? $this->platform : null,
        ], auth()->user());

        $this->plaintextToken = $result['token'];
        $this->name = '';
        $this->deviceUuid = (string) Str::uuid();
        $this->notify('Scanner registered. Copy the token now — it will not be shown again.');
    }

    public function revoke(int $deviceId, RevokeScannerDevice $revoke): void
    {
        $device = ScannerDevice::query()->inSchool()->findOrFail($deviceId);

        $owns = (int) $device->user_id === (int) auth()->id();
        abort_unless(
            ($owns && auth()->user()->can('scan attendance'))
                || auth()->user()->can('manage attendance settings'),
            403,
        );

        $revoke->revoke($device, auth()->user());
        $this->notify('Scanner revoked.');
    }

    public function render(): View
    {
        $devices = ScannerDevice::query()
            ->inSchool()
            ->with('user')
            ->when(
                !auth()->user()->can('manage attendance settings'),
                fn ($q) => $q->where('user_id', auth()->id()),
            )
            ->orderByDesc('id')
            ->get();

        return view('livewire.scanner-device-manager', [
            'devices' => $devices,
            'activeStatus' => ScannerDeviceStatus::Active,
        ]);
    }
}
