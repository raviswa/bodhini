<?php

use App\Console\Commands\AdvanceAcademicCalendar;
use App\Console\Commands\ApplyConfirmedGuardianLeave;
use App\Console\Commands\CheckBackup;
use App\Console\Commands\CreateBackup;
use App\Console\Commands\EndLeaversAccess;
use App\Console\Commands\GenerateUpcomingAcademicCycles;
use App\Console\Commands\MatchStaticUpaBankStatements;
use App\Console\Commands\NudgeOwnersForBankStatements;
use App\Console\Commands\PollFeePaymentQrStatus;
use App\Console\Commands\PostRecurringProgrammeFees;
use App\Console\Commands\PostTermProgrammeFees;
use App\Console\Commands\ProcessNotices;
use App\Console\Commands\PruneExpiredInvitations;
use App\Console\Commands\RefreshDemoData;
use App\Console\Commands\RehearseRestore;
use App\Console\Commands\RemindDueProgrammeFees;
use App\Console\Commands\RemindOpenFeePaymentOrders;
use App\Console\Commands\RetryUpiRefunds;
use App\Console\Commands\SendAcademicCalendarReminders;
use App\Console\Commands\SendBirthdayReminders;
use App\Console\Commands\SendDayProgrammeAbsentAlerts;
use App\Console\Commands\SweepFeePaymentOrderHolds;
use App\Console\Commands\SweepLateUpiPayments;
use App\Http\Controllers\HealthController;
use App\Jobs\RecordQueueHeartbeat;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Use one server for scheduled work; each server records its own scheduler heartbeat.
Schedule::call(function (): void {
    Cache::forever(HealthController::SCHEDULER_KEY, now());
})->everyMinute()->name('scheduler-heartbeat');

Schedule::job(new RecordQueueHeartbeat)->everyMinute()->name('queue-heartbeat')->onOneServer();

Schedule::command(PruneExpiredInvitations::class)->hourly()->withoutOverlapping()->onOneServer();

Schedule::command(ProcessNotices::class)->everyFifteenMinutes()->withoutOverlapping()->onOneServer();

Schedule::command(EndLeaversAccess::class)->dailyAt('00:15')->withoutOverlapping()->onOneServer();

// Automatic advancement only opens periods. Closure requires confirmation.
Schedule::command(AdvanceAcademicCalendar::class)->dailyAt('00:30')->withoutOverlapping()->onOneServer();

Schedule::command(ApplyConfirmedGuardianLeave::class)->dailyAt('00:45')->withoutOverlapping()->onOneServer();

Schedule::command(GenerateUpcomingAcademicCycles::class)->weeklyOn(1, '01:00')->withoutOverlapping()->onOneServer();

Schedule::command(SendAcademicCalendarReminders::class)->dailyAt('07:15')->withoutOverlapping()->onOneServer();

Schedule::command(SendBirthdayReminders::class)->dailyAt('06:00')->withoutOverlapping()->onOneServer();
Schedule::command(SendDayProgrammeAbsentAlerts::class)->everyFifteenMinutes()->between('7:00', '18:00')->withoutOverlapping()->onOneServer();

Schedule::command(PostRecurringProgrammeFees::class)->monthlyOn(1, '02:15')->withoutOverlapping()->onOneServer();

Schedule::command(PostTermProgrammeFees::class)->monthlyOn(1, '02:20')->withoutOverlapping()->onOneServer();

Schedule::command(SweepFeePaymentOrderHolds::class)->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command(PollFeePaymentQrStatus::class)->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command(SweepLateUpiPayments::class)->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command(RetryUpiRefunds::class)->everyTenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command(RemindOpenFeePaymentOrders::class)->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command(RemindDueProgrammeFees::class)->dailyAt('09:00')->withoutOverlapping()->onOneServer();
Schedule::command(MatchStaticUpaBankStatements::class)->weeklyOn(1, '04:30')->withoutOverlapping()->onOneServer();
Schedule::command(NudgeOwnersForBankStatements::class)->dailyAt('10:00')->withoutOverlapping()->onOneServer();

// Include uploaded files so restored database references have matching files.
Schedule::command(CreateBackup::class, ['--with-files'])->dailyAt('01:30')->withoutOverlapping()->onOneServer();

// Restore only with a rehearsal connection; otherwise inspect the backup.
Schedule::command(RehearseRestore::class)->weeklyOn(7, '03:00')->withoutOverlapping()->onOneServer();

Schedule::command(CheckBackup::class)->dailyAt('07:00')->onOneServer();

Schedule::command(RefreshDemoData::class)->hourly()->when(fn (): bool => (bool) config('demo.enabled'))->withoutOverlapping()->onOneServer();

Schedule::command('queue:prune-failed --hours=336')->daily()->onOneServer();
Schedule::command('queue:prune-batches --hours=336')->daily()->onOneServer();
