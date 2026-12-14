<?php

namespace App\Livewire;

use App\Actions\Attendance\SaveAttendanceSetting;
use App\Enums\AttendanceDayMode;
use App\Enums\Feature;
use App\Enums\PickupVerificationMode;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\AttendanceSetting;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Campus defaults for QR attendance and pickup checks.
 */
class AttendanceSettingsForm extends Component
{
    use DispatchesStatusNotifications;

    public string $mode = AttendanceDayMode::InOut->value;

    public string $pickupVerification = PickupVerificationMode::Off->value;

    public int $debounceSeconds = 30;

    public int $offlineMaxSkewMinutes = 1440;

    public bool $requireInOutForHourlyFees = true;

    public function mount(): void
    {
        abort_unless(features()->enabled(Feature::Attendance), 404);
        Gate::authorize('manage attendance settings');

        $setting = AttendanceSetting::query()
            ->inSchool()
            ->whereNull('program_id')
            ->first();

        if ($setting !== null) {
            $this->mode = $setting->mode->value;
            $this->pickupVerification = $setting->pickup_verification->value;
            $this->debounceSeconds = (int) $setting->debounce_seconds;
            $this->offlineMaxSkewMinutes = (int) $setting->offline_max_skew_minutes;
            $this->requireInOutForHourlyFees = (bool) $setting->require_in_out_for_hourly_fees;
        }
    }

    public function save(SaveAttendanceSetting $save): void
    {
        Gate::authorize('manage attendance settings');

        $this->validate([
            'mode' => ['required', 'in:'.implode(',', array_map(fn (AttendanceDayMode $m): string => $m->value, AttendanceDayMode::cases()))],
            'pickupVerification' => ['required', 'in:'.implode(',', array_map(fn (PickupVerificationMode $m): string => $m->value, PickupVerificationMode::cases()))],
            'debounceSeconds' => ['required', 'integer', 'min:5', 'max:300'],
            'offlineMaxSkewMinutes' => ['required', 'integer', 'min:60', 'max:10080'],
            'requireInOutForHourlyFees' => ['boolean'],
        ]);

        $save->saveCampusDefault(current_school(), [
            'mode' => $this->mode,
            'pickup_verification' => $this->pickupVerification,
            'debounce_seconds' => $this->debounceSeconds,
            'offline_max_skew_minutes' => $this->offlineMaxSkewMinutes,
            'require_in_out_for_hourly_fees' => $this->requireInOutForHourlyFees,
        ], auth()->user());

        $this->notify('Attendance settings saved.');
    }

    public function render(): View
    {
        return view('livewire.attendance-settings-form', [
            'modes' => AttendanceDayMode::cases(),
            'pickupModes' => PickupVerificationMode::cases(),
        ]);
    }
}
