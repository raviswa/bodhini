<?php

namespace App\Console\Commands;

use App\Actions\Attendance\ApplyConfirmedGuardianLeaveToRegister;
use App\Enums\StudentGuardianLeaveStatus;
use App\Models\StudentGuardianLeaveRequest;
use Illuminate\Console\Command;

/**
 * Write confirmed guardian leave onto the register when each school day arrives.
 */
class ApplyConfirmedGuardianLeave extends Command
{
    protected $signature = 'guardian-leave:apply-confirmed';

    protected $description = 'Apply confirmed guardian leave to attendance registers for days that have started';

    public function handle(ApplyConfirmedGuardianLeaveToRegister $apply): int
    {
        $applied = 0;

        StudentGuardianLeaveRequest::query()
            ->where('status', StudentGuardianLeaveStatus::Confirmed)
            ->where(function ($query): void {
                $query->whereNull('register_applied_through')
                    ->orWhereColumn('register_applied_through', '<', 'leave_until');
            })
            ->orderBy('id')
            ->each(function (StudentGuardianLeaveRequest $leave) use ($apply, &$applied): void {
                $apply->apply($leave);
                $applied++;
            });

        $this->info("Applied confirmed guardian leave for {$applied} request(s).");

        return self::SUCCESS;
    }
}
