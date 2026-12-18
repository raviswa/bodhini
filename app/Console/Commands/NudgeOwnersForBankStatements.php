<?php

namespace App\Console\Commands;

use App\Enums\StaticUpaClaimStatus;
use App\Models\School;
use App\Models\SchoolPaymentSetting;
use App\Models\SchoolStatementNudgeState;
use App\Models\StaticUpaPaymentClaim;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class NudgeOwnersForBankStatements extends Command
{
    protected $signature = 'fees:nudge-statement-uploads';

    protected $description = 'Nudge campus admins/accountants while static UPA claims await a bank statement.';

    public function handle(): int
    {
        $weekStarting = now()->startOfWeek()->toDateString();

        SchoolPaymentSetting::query()
            ->where('static_upa_enabled', true)
            ->orderBy('id')
            ->each(function (SchoolPaymentSetting $settings) use ($weekStarting): void {
                $pending = StaticUpaPaymentClaim::query()
                    ->where('school_id', $settings->school_id)
                    ->where('status', StaticUpaClaimStatus::Pending)
                    ->count();

                if ($pending === 0) {
                    SchoolStatementNudgeState::query()
                        ->where('school_id', $settings->school_id)
                        ->where('week_starting', $weekStarting)
                        ->whereNull('cleared_at')
                        ->update(['cleared_at' => now()]);

                    return;
                }

                $state = SchoolStatementNudgeState::query()->firstOrCreate(
                    [
                        'school_id' => $settings->school_id,
                        'week_starting' => $weekStarting,
                    ],
                    ['nudge_count' => 0],
                );

                if ($state->cleared_at !== null) {
                    return;
                }

                if ($state->last_nudged_at !== null && $state->last_nudged_at->gt(now()->subDay())) {
                    return;
                }

                $school = School::query()->find($settings->school_id);

                Log::info('Bank statement upload nudge.', [
                    'school_id' => $settings->school_id,
                    'school_name' => $school?->name,
                    'pending_claims' => $pending,
                    'week_starting' => $weekStarting,
                ]);

                $state->forceFill([
                    'last_nudged_at' => now(),
                    'nudge_count' => $state->nudge_count + 1,
                ])->save();
            });

        return self::SUCCESS;
    }
}
