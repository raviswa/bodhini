<?php

namespace App\Actions\Finance;

use App\Models\ProgramParticipation;
use App\Models\ProgramParticipationSessionBalance;
use Illuminate\Support\Facades\DB;

/**
 * Decrement one session from the oldest active pack on a programme place.
 */
class ConsumeSessionPackSession
{
    /**
     * @return array{consumed: bool, balance_id: int|null, remaining: int|null}
     */
    public function consume(ProgramParticipation $participation): array
    {
        return DB::transaction(function () use ($participation): array {
            $balance = ProgramParticipationSessionBalance::query()
                ->where('program_participation_id', $participation->id)
                ->where('sessions_remaining', '>', 0)
                ->orderBy('purchased_at')
                ->lockForUpdate()
                ->first();

            if ($balance === null) {
                return ['consumed' => false, 'balance_id' => null, 'remaining' => null];
            }

            $balance->sessions_remaining = (int) $balance->sessions_remaining - 1;
            $balance->save();

            return [
                'consumed' => true,
                'balance_id' => $balance->id,
                'remaining' => (int) $balance->sessions_remaining,
            ];
        });
    }
}
