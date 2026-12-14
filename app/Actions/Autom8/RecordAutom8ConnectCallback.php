<?php

namespace App\Actions\Autom8;

use App\Models\Autom8ConnectSession;
use Illuminate\Support\Facades\DB;

class RecordAutom8ConnectCallback
{
    /**
     * @param  array{state: string, workspace_id: string, channel_id: string}  $payload
     */
    public function record(array $payload): Autom8ConnectSession
    {
        return DB::transaction(function () use ($payload): Autom8ConnectSession {
            $session = Autom8ConnectSession::query()
                ->where('state', $payload['state'])
                ->whereNull('claimed_at')
                ->lockForUpdate()
                ->firstOrFail();

            $session->forceFill([
                'callback_workspace_id' => $payload['workspace_id'],
                'callback_channel_id' => $payload['channel_id'],
                'callback_received_at' => now(),
            ])->save();

            return $session->refresh();
        });
    }
}
