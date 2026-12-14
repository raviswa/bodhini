<?php

namespace App\Actions\IdCard;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\IdCredentialEventAction;
use App\Enums\IdCredentialStatus;
use App\Models\IdCredential;
use App\Models\IdCredentialEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Permanently stop a credential from resolving for attendance.
 */
class DeactivateIdCredential
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function deactivate(IdCredential $credential, ?string $reason = null, ?User $actor = null): IdCredential
    {
        $actor ??= auth()->user();

        if (in_array($credential->status, [IdCredentialStatus::Deactivated, IdCredentialStatus::Replaced], true)) {
            throw new InvalidArgumentException('This ID card is already inactive.');
        }

        return DB::transaction(function () use ($credential, $reason, $actor): IdCredential {
            $credential->forceFill([
                'status' => IdCredentialStatus::Deactivated,
                'deactivated_at' => now(),
                'deactivated_by' => $actor?->id,
                'replacement_reason' => $reason ?? $credential->replacement_reason,
            ])->save();

            IdCredentialEvent::query()->create([
                'credential_id' => $credential->id,
                'organization_id' => $credential->organization_id,
                'school_id' => $credential->school_id,
                'action' => IdCredentialEventAction::Deactivated,
                'actor_id' => $actor?->id,
                'reason' => $reason,
                'context' => ['card_number' => $credential->card_number],
            ]);

            $this->recordAuditEvent->record(
                AuditAction::IdCredentialDeactivated,
                $credential,
                [
                    'card_number' => $credential->card_number,
                    'reason' => $reason,
                ],
                $actor,
                $credential->school,
            );

            return $credential->refresh();
        });
    }
}
