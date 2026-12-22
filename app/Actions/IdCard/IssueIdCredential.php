<?php

namespace App\Actions\IdCard;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\GuardianConsentKind;
use App\Enums\IdCredentialEventAction;
use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Models\AuthorisedPickup;
use App\Models\IdCredential;
use App\Models\IdCredentialEvent;
use App\Models\School;
use App\Models\StaffProfile;
use App\Models\StudentRecord;
use App\Models\User;
use App\Services\IdCard\CredentialQrCode;
use App\Services\IdCard\IdCredentialToken;
use App\Services\Parent\GuardianLinkConsent;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Issue a scannable ID credential for a child or staff member.
 *
 * Returns the plaintext token once; only the hash is stored.
 */
class IssueIdCredential
{
    public function __construct(
        private IdCredentialToken $tokens,
        private CredentialQrCode $qrCodes,
        private RecordAuditEvent $recordAuditEvent,
        private GuardianLinkConsent $guardianLinkConsent,
    ) {}

    /**
     * @return array{credential: IdCredential, token: string, public_url: string, qr_data_uri: string}
     */
    public function issue(
        IdCredentialSubjectType $subjectType,
        int $subjectId,
        School $school,
        ?User $actor = null,
    ): array {
        $actor ??= auth()->user();
        $organization = $school->organization;

        if ($organization === null) {
            throw new RuntimeException('A campus must belong to an organization before ID cards can be issued.');
        }

        $organizationId = $organization->id;

        $this->assertSubjectBelongsToSchool($subjectType, $subjectId, $school->id);

        $activeExists = IdCredential::query()
            ->where('school_id', $school->id)
            ->where('subject_type', $subjectType)
            ->where('subject_id', $subjectId)
            ->where('status', IdCredentialStatus::Active)
            ->exists();

        if ($activeExists) {
            throw new InvalidArgumentException('This person already has an active ID card. Replace it instead of issuing another.');
        }

        $this->assertPhotoConsentForStudentCard($subjectType, $subjectId);

        return DB::transaction(function () use ($subjectType, $subjectId, $school, $organizationId, $actor): array {
            $pair = $this->tokens->generate();
            $cardNumber = $this->uniqueCardNumber($school->id);

            $credential = IdCredential::query()->create([
                'organization_id' => $organizationId,
                'school_id' => $school->id,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'token_hash' => $pair['hash'],
                'token_ciphertext' => encrypt($pair['token']),
                'status' => IdCredentialStatus::Active,
                'card_number' => $cardNumber,
                'issued_at' => now(),
                'activated_at' => now(),
                'issued_by' => $actor?->id,
            ]);

            IdCredentialEvent::query()->create([
                'credential_id' => $credential->id,
                'organization_id' => $organizationId,
                'school_id' => $school->id,
                'action' => IdCredentialEventAction::Issued,
                'actor_id' => $actor?->id,
                'context' => [
                    'subject_type' => $subjectType->value,
                    'subject_id' => $subjectId,
                    'card_number' => $cardNumber,
                ],
            ]);

            $this->recordAuditEvent->record(
                AuditAction::IdCredentialIssued,
                $credential,
                [
                    'subject_type' => $subjectType->value,
                    'subject_id' => $subjectId,
                    'card_number' => $cardNumber,
                ],
                $actor,
                $school,
            );

            $publicUrl = $this->tokens->publicUrl($pair['token']);

            return [
                'credential' => $credential->refresh(),
                'token' => $pair['token'],
                'public_url' => $publicUrl,
                'qr_data_uri' => $this->qrCodes->dataUri($publicUrl),
            ];
        });
    }

    private function assertPhotoConsentForStudentCard(IdCredentialSubjectType $type, int $subjectId): void
    {
        if ($type !== IdCredentialSubjectType::StudentRecord) {
            return;
        }

        $enrollment = StudentRecord::query()->with('user')->find($subjectId);
        $learner = $enrollment?->user;

        if ($learner === null || trim((string) $learner->profile_photo_path) === '') {
            return;
        }

        if (!$this->guardianLinkConsent->has($learner, GuardianConsentKind::PhotoOnId)) {
            throw new InvalidArgumentException('Record parental consent for photo on ID before issuing a card with a photo.');
        }
    }

    private function assertSubjectBelongsToSchool(IdCredentialSubjectType $type, int $subjectId, int $schoolId): void
    {
        $belongs = match ($type) {
            IdCredentialSubjectType::StudentRecord => StudentRecord::query()
                ->whereKey($subjectId)
                ->where('school_id', $schoolId)
                ->exists(),
            IdCredentialSubjectType::StaffProfile => StaffProfile::query()
                ->whereKey($subjectId)
                ->where('school_id', $schoolId)
                ->exists(),
            IdCredentialSubjectType::AuthorisedPickup => AuthorisedPickup::query()
                ->whereKey($subjectId)
                ->where('school_id', $schoolId)
                ->exists(),
        };

        if (!$belongs) {
            throw new InvalidArgumentException('That person is not on this campus.');
        }
    }

    private function uniqueCardNumber(int $schoolId): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $number = $this->tokens->nextCardNumber($schoolId);

            if (!IdCredential::query()->where('school_id', $schoolId)->where('card_number', $number)->exists()) {
                return $number;
            }
        }

        throw new RuntimeException('Could not allocate a unique card number.');
    }
}
