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
 * Replace an active credential: old hash stops resolving; new token returned once.
 */
class ReplaceIdCredential
{
    public function __construct(
        private IssueIdCredential $issueIdCredential,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @return array{credential: IdCredential, token: string, public_url: string, qr_data_uri: string, previous: IdCredential}
     */
    public function replace(IdCredential $credential, ?string $reason = null, ?User $actor = null): array
    {
        $actor ??= auth()->user();

        if ($credential->status !== IdCredentialStatus::Active) {
            throw new InvalidArgumentException('Only an active ID card can be replaced.');
        }

        return DB::transaction(function () use ($credential, $reason, $actor): array {
            // Stop the old token before issuing the next one.
            $credential->forceFill([
                'status' => IdCredentialStatus::Replaced,
                'replaced_at' => now(),
                'replacement_reason' => $reason,
            ])->save();

            $issued = $this->issueIdCredential->issue(
                $credential->subject_type,
                $credential->subject_id,
                $credential->school,
                $actor,
            );

            $credential->forceFill([
                'replaced_by_id' => $issued['credential']->id,
            ])->save();

            IdCredentialEvent::query()->create([
                'credential_id' => $credential->id,
                'organization_id' => $credential->organization_id,
                'school_id' => $credential->school_id,
                'action' => IdCredentialEventAction::Replaced,
                'actor_id' => $actor?->id,
                'reason' => $reason,
                'context' => [
                    'replaced_by_id' => $issued['credential']->id,
                    'card_number' => $credential->card_number,
                ],
            ]);

            $this->recordAuditEvent->record(
                AuditAction::IdCredentialReplaced,
                $credential,
                [
                    'previous_card_number' => $credential->card_number,
                    'new_card_number' => $issued['credential']->card_number,
                    'reason' => $reason,
                ],
                $actor,
                $credential->school,
            );

            return [
                ...$issued,
                'previous' => $credential->refresh(),
            ];
        });
    }
}
