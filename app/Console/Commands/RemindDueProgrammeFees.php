<?php

namespace App\Console\Commands;

use App\Actions\Autom8\EnqueueAutom8PartnerEvent;
use App\Exceptions\Autom8SendBlockedException;
use App\Models\StudentFeePaymentSchedule;
use App\Models\StudentRecord;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Autom8\TenantWhatsappChannelResolver;
use App\Services\Finance\StudentFeeBalance;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RemindDueProgrammeFees extends Command
{
    protected $signature = 'programme-fees:remind-due {--school= : Limit to one school id}';

    protected $description = 'Send fee_due_reminder WhatsApp messages for enrollments with unpaid programme fees.';

    public function handle(
        StudentFeeBalance $balances,
        TenantWhatsappChannelResolver $channels,
        EnqueueAutom8PartnerEvent $enqueue,
        ParentApiPhone $phones,
    ): int {
        $schoolId = $this->option('school');

        StudentRecord::query()
            ->attending()
            ->when($schoolId !== null, fn ($query) => $query->where('school_id', (int) $schoolId))
            ->with(['user', 'school.organization'])
            ->orderBy('id')
            ->each(function (StudentRecord $enrollment) use ($balances, $channels, $enqueue, $phones): void {
                $owedPaise = $balances->owedPaise($enrollment);

                if ($owedPaise <= 0) {
                    return;
                }

                $school = $enrollment->school;

                if ($school?->organization === null) {
                    return;
                }

                $channel = $channels->forCampus($school->organization, $school);

                if ($channel === null) {
                    return;
                }

                $dueDate = StudentFeePaymentSchedule::query()
                    ->where('student_record_id', $enrollment->id)
                    ->whereNull('paid_ledger_entry_id')
                    ->orderBy('due_on')
                    ->value('due_on');

                foreach ($this->guardians($enrollment) as $guardian) {
                    $recipient = $phones->normalize((string) $guardian->phone);

                    if ($recipient === '') {
                        continue;
                    }

                    try {
                        $enqueue->enqueue(
                            $channel,
                            'fee_due_reminder',
                            'en',
                            $recipient,
                            TenantWhatsappChannel::campusKeyForSchool($school),
                            [
                                'guardian_name' => (string) $guardian->name,
                                'child_first_name' => (string) str($enrollment->user?->name ?? 'Child')->before(' '),
                                'campus_name' => (string) $school->name,
                                'amount' => number_format($owedPaise / 100, 2, '.', ''),
                                'due_date' => $dueDate !== null
                                    ? (string) $dueDate
                                    : now()->toDateString(),
                            ],
                            strtoupper(substr(hash('sha256', 'fee_due_reminder:'.$enrollment->id.':'.$guardian->id.':'.now()->toDateString()), 0, 26)),
                        );
                    } catch (Autom8SendBlockedException $exception) {
                        Log::info('Programme fee due reminder not sent.', [
                            'student_record_id' => $enrollment->id,
                            'guardian_user_id' => $guardian->id,
                            'reason' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        return self::SUCCESS;
    }

    /**
     * @return list<User>
     */
    private function guardians(StudentRecord $enrollment): array
    {
        if ($enrollment->user_id === null) {
            return [];
        }

        $parentRecordIds = DB::table('parent_record_user')
            ->where('user_id', $enrollment->user_id)
            ->pluck('parent_record_id');

        return User::query()
            ->whereIn('id', DB::table('parent_records')->whereIn('id', $parentRecordIds)->pluck('user_id'))
            ->whereNotNull('phone')
            ->orderBy('id')
            ->get()
            ->all();
    }
}
