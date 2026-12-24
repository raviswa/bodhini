<?php

namespace App\Actions\Autom8;

use App\Contracts\Autom8\Autom8PartnerClient;
use App\Models\GuardianMarketingConsent;
use App\Models\Organization;
use App\Models\ParentRecord;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\ParentApi\ParentApiPhone;
use Illuminate\Support\Str;

class ImportAutom8GuardianConsent
{
    public function __construct(
        private Autom8PartnerClient $partnerClient,
        private ParentApiPhone $phones,
        private RecordGuardianMarketingConsent $recordConsent,
    ) {}

    /**
     * @return array{
     *     imported: list<array{phone_e164: string, status: string}>,
     *     unmatched: list<array{phone_e164: string, status: string}>,
     *     skipped_unknown: list<array{phone_e164: string, status: string}>
     * }
     */
    public function import(Organization $organization): array
    {
        $contacts = $this->partnerClient->listLinkedContacts(
            (string) $organization->public_id,
            (string) Str::ulid(),
        );

        $imported = [];
        $unmatched = [];
        $skippedUnknown = [];

        foreach ($contacts as $contact) {
            $phone = $this->phones->normalize($contact['phone_e164']);
            $status = $contact['status'];
            $source = isset($contact['source']) ? (string) $contact['source'] : null;
            $capturedAt = isset($contact['captured_at']) ? (string) $contact['captured_at'] : null;

            if ($phone === '') {
                continue;
            }

            $guardian = $this->guardianForPhone($organization, $phone);

            if ($guardian === null) {
                $unmatched[] = ['phone_e164' => $phone, 'status' => $status];

                continue;
            }

            if ($status !== 'opted_in' && $status !== 'opted_out' || $source === null || $source === '' || $capturedAt === null || $capturedAt === '') {
                $skippedUnknown[] = ['phone_e164' => $phone, 'status' => 'unknown'];
                GuardianMarketingConsent::query()->firstOrCreate(
                    [
                        'organization_id' => $organization->id,
                        'phone_e164' => $phone,
                    ],
                    [
                        'user_id' => $guardian->id,
                        'opted_in_at' => null,
                        'opted_out_at' => null,
                    ],
                );

                continue;
            }

            if ($status === 'opted_out') {
                $record = $this->recordConsent->recordOptOut($organization, $phone, 'marketing');
                $record->forceFill([
                    'user_id' => $guardian->id,
                    'source' => $source,
                    'captured_at' => $capturedAt,
                    'opted_out_at' => $capturedAt,
                ])->save();
                $imported[] = ['phone_e164' => $phone, 'status' => 'opted_out'];

                continue;
            }

            $existing = GuardianMarketingConsent::query()
                ->where('organization_id', $organization->id)
                ->where('phone_e164', $phone)
                ->first();

            if ($existing?->opted_out_at !== null) {
                $skippedUnknown[] = ['phone_e164' => $phone, 'status' => 'opted_out'];

                continue;
            }

            $record = $this->recordConsent->recordOptIn($organization, $phone, $source, $guardian);
            $record->forceFill([
                'captured_at' => $capturedAt,
                'opted_in_at' => $capturedAt,
            ])->save();
            $imported[] = ['phone_e164' => $phone, 'status' => 'opted_in'];
        }

        return [
            'imported' => $imported,
            'unmatched' => $unmatched,
            'skipped_unknown' => $skippedUnknown,
        ];
    }

    private function guardianForPhone(Organization $organization, string $phoneE164): ?User
    {
        $schoolIds = $organization->schools()->pluck('id');

        foreach (User::query()->whereIn('phone', $this->phones->variants($phoneE164))->get() as $guardian) {
            $parentRecord = $guardian->parentRecord;
            if (!$parentRecord instanceof ParentRecord) {
                continue;
            }

            $learnerIds = $parentRecord->students()->pluck('users.id');

            $attends = StudentRecord::query()
                ->whereIn('user_id', $learnerIds)
                ->whereIn('school_id', $schoolIds)
                ->exists();

            if ($attends) {
                return $guardian;
            }
        }

        return null;
    }
}
