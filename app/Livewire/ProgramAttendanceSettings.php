<?php

namespace App\Livewire;

use App\Actions\Attendance\SaveAttendanceSetting;
use App\Enums\AttendanceDayMode;
use App\Enums\Feature;
use App\Enums\PickupVerificationMode;
use App\Livewire\Concerns\DispatchesStatusNotifications;
use App\Models\AttendanceSetting;
use App\Models\Program;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProgramAttendanceSettings extends Component
{
    use DispatchesStatusNotifications;

    public Program $program;

    #[Locked]
    public bool $canManage = false;

    public string $mode = AttendanceDayMode::InOut->value;

    public string $pickupVerification = PickupVerificationMode::Off->value;

    public int $debounceSeconds = 30;

    public function mount(Program $program): void
    {
        abort_unless(features()->enabled(Feature::Attendance), 404);
        Gate::authorize('view', $program);
        $this->program = $program;
        $this->canManage = auth()->user()->can('manage attendance settings');

        $setting = AttendanceSetting::query()
            ->where('school_id', $program->school_id)
            ->where('program_id', $program->id)
            ->first();

        if ($setting !== null) {
            $this->mode = $setting->mode->value;
            $this->pickupVerification = $setting->pickup_verification->value;
            $this->debounceSeconds = (int) $setting->debounce_seconds;
        }
    }

    public function save(SaveAttendanceSetting $save): void
    {
        abort_unless($this->canManage, 403);

        $this->validate([
            'mode' => ['required', 'string'],
            'pickupVerification' => ['required', 'string'],
            'debounceSeconds' => ['required', 'integer', 'min:5', 'max:300'],
        ]);

        $save->save(
            current_school(),
            $this->program,
            [
                'mode' => $this->mode,
                'pickup_verification' => $this->pickupVerification,
                'debounce_seconds' => $this->debounceSeconds,
            ],
            auth()->user(),
        );

        $this->notify('Programme attendance settings saved.');
    }

    public function render()
    {
        return view('livewire.program-attendance-settings', [
            'modes' => AttendanceDayMode::cases(),
            'pickupModes' => PickupVerificationMode::cases(),
        ]);
    }
}
