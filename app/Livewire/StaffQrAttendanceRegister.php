<?php

namespace App\Livewire;

use App\Enums\AttendanceDayStatus;
use App\Enums\Feature;
use App\Enums\StaffStatus;
use App\Models\AttendanceDay;
use App\Models\StaffProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Staff In/Out rows derived from QR scan events.
 */
class StaffQrAttendanceRegister extends Component
{
    #[Url(as: 'attended_on')]
    public string $attendedOn = '';

    public function mount(): void
    {
        abort_unless(features()->enabled(Feature::Attendance), 404);
        Gate::authorize('read attendance');
        $this->attendedOn = $this->attendedOn !== '' ? $this->attendedOn : now()->toDateString();
    }

    public function render(): View
    {
        $date = Carbon::parse($this->attendedOn)->toDateString();

        $staff = StaffProfile::query()
            ->inSchool()
            ->where('status', '!=', StaffStatus::Left->value)
            ->with('user')
            ->orderBy('id')
            ->get();

        $days = AttendanceDay::query()
            ->inSchool()
            ->where('subject_type', 'staff_profile')
            ->whereDate('attended_on', $date)
            ->get()
            ->keyBy('subject_id');

        $rows = $staff->map(function (StaffProfile $profile) use ($days): array {
            $day = $days->get($profile->id);

            return [
                'name' => $profile->user?->name ?? 'Staff',
                'status' => $day?->status?->label() ?? AttendanceDayStatus::NotRecorded->label(),
                'in' => $day?->first_in_at?->format('H:i') ?? '—',
                'out' => $day?->last_out_at?->format('H:i') ?? '—',
                'minutes' => $day?->total_minutes ?? 0,
            ];
        });

        return view('livewire.staff-qr-attendance-register', [
            'rows' => $rows,
        ]);
    }
}
