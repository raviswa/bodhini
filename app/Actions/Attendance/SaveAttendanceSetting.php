<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceDayMode;
use App\Enums\PickupVerificationMode;
use App\Exceptions\InvalidValueException;
use App\Models\AttendanceSetting;
use App\Models\Program;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveAttendanceSetting
{
    /**
     * @param  array{
     *     mode: AttendanceDayMode|string,
     *     pickup_verification: PickupVerificationMode|string,
     *     debounce_seconds?: int,
     *     offline_max_skew_minutes?: int,
     *     require_in_out_for_hourly_fees?: bool,
     *     allow_multiple_pairs?: bool,
     * }  $attributes
     *
     * @throws InvalidValueException
     */
    public function saveCampusDefault(School $school, array $attributes, User $actor): AttendanceSetting
    {
        return $this->save($school, null, $attributes, $actor);
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws InvalidValueException
     */
    public function save(School $school, ?Program $program, array $attributes, User $actor): AttendanceSetting
    {
        if ($school->organization_id === null) {
            throw new InvalidValueException('This campus must belong to an organization.');
        }

        if ($program !== null && $program->school_id !== $school->id) {
            throw new InvalidValueException('This programme is not on this campus.');
        }

        return DB::transaction(function () use ($school, $program, $attributes): AttendanceSetting {
            $setting = AttendanceSetting::query()->firstOrNew([
                'school_id' => $school->id,
                'program_id' => $program?->id,
            ]);

            $setting->organization_id = $school->organization_id;
            $setting->mode = $attributes['mode'] instanceof AttendanceDayMode
                ? $attributes['mode']
                : AttendanceDayMode::from((string) $attributes['mode']);
            $setting->pickup_verification = $attributes['pickup_verification'] instanceof PickupVerificationMode
                ? $attributes['pickup_verification']
                : PickupVerificationMode::from((string) $attributes['pickup_verification']);
            $setting->debounce_seconds = (int) ($attributes['debounce_seconds'] ?? 30);
            $setting->offline_max_skew_minutes = (int) ($attributes['offline_max_skew_minutes'] ?? 1440);
            $setting->require_in_out_for_hourly_fees = (bool) ($attributes['require_in_out_for_hourly_fees'] ?? true);
            $setting->allow_multiple_pairs = (bool) ($attributes['allow_multiple_pairs'] ?? true);
            $setting->save();

            return $setting;
        });
    }
}
