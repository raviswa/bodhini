<?php

namespace App\Services\Scanner;

use App\Actions\Attendance\RecordProgramAttendance;
use App\Enums\AttendanceDayMode;
use App\Enums\AttendanceDayStatus;
use App\Enums\AttendanceEventSource;
use App\Enums\AttendanceEventType;
use App\Enums\GuardianConsentKind;
use App\Enums\IdCredentialStatus;
use App\Enums\IdCredentialSubjectType;
use App\Enums\PickupVerificationMode;
use App\Enums\ProgramType;
use App\Models\AttendanceDay;
use App\Models\AttendanceEvent;
use App\Models\AttendanceSetting;
use App\Models\AuthorisedPickup;
use App\Models\IdCredential;
use App\Models\Program;
use App\Models\ScannerDevice;
use App\Models\StaffProfile;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Services\Attendance\AttendanceEngine;
use App\Services\Attendance\AttendanceSettingsResolver;
use App\Services\Attendance\ProgrammeAttendanceResolver;
use App\Services\Attendance\ProgrammeScopeKey;
use App\Services\IdCard\IdCredentialToken;
use App\Services\Parent\GuardianLinkConsent;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Apply one QR scan from a registered device (live or offline sync item).
 */
class ProcessScannerScan
{
    public const DEBOUNCE_SECONDS = 30;

    public const CLOCK_SKEW_MINUTES = 1440; // 24h

    public function __construct(
        private IdCredentialToken $credentialTokens,
        private RecordProgramAttendance $recordProgramAttendance,
        private AttendanceEngine $engine,
        private ProgrammeAttendanceResolver $programmeResolver,
        private GuardianLinkConsent $guardianLinkConsent,
        private AttendanceSettingsResolver $attendanceSettings,
    ) {}

    /**
     * @param  array{
     *     credential_token: string,
     *     recorded_at?: ?string,
     *     client_event_id?: ?string,
     *     program_id?: ?int,
     *     event_type?: ?string,
     *     pickup_credential_token?: ?string,
     * }  $payload
     * @return array{ok: true, status: string, data: array<string, mixed>}|array{ok: false, status: int, body: array<string, mixed>}
     */
    public function handle(ScannerDevice $device, array $payload, AttendanceEventSource $source = AttendanceEventSource::Qr): array
    {
        $school = $device->school;
        $receivedAt = now();
        $recordedAt = isset($payload['recorded_at']) && $payload['recorded_at']
            ? Carbon::parse($payload['recorded_at'])
            : $receivedAt->copy();

        $programId = isset($payload['program_id']) ? (int) $payload['program_id'] : ($device->default_program_id ? (int) $device->default_program_id : null);

        $settings = $this->attendanceSettings->forScan($school, $programId);

        $meta = [];
        $skewMinutes = abs($recordedAt->diffInMinutes($receivedAt));

        if ($skewMinutes > $settings->offline_max_skew_minutes) {
            $meta['clock_skew'] = true;
            $meta['skew_minutes'] = (int) $skewMinutes;
        }

        $clientEventId = $payload['client_event_id'] ?? (string) Str::uuid();
        $token = (string) $payload['credential_token'];

        $lookup = $this->lookupCredential($token, $school->id);

        if ($lookup['status'] !== 'ok') {
            return [
                'ok' => false,
                'status' => $lookup['http'],
                'body' => ['message' => $lookup['message'], 'code' => $lookup['code']],
            ];
        }

        /** @var IdCredential $credential */
        $credential = $lookup['credential'];

        $eventType = $this->resolveEventType(
            $payload['event_type'] ?? null,
            $credential,
            $school->id,
            $recordedAt,
            $programId,
        );

        if ($this->isDebounced($credential, $eventType, $recordedAt, $school->id, $settings)) {
            return [
                'ok' => true,
                'status' => 'already_scanned',
                'data' => [
                    'code' => 'already_scanned',
                    'message' => 'Already scanned.',
                    'card_number' => $credential->card_number,
                ],
            ];
        }

        if ($credential->subject_type === IdCredentialSubjectType::StudentRecord) {
            return $this->recordChild(
                $device,
                $credential,
                $eventType,
                $recordedAt,
                $clientEventId,
                $programId,
                $source,
                $meta,
                $settings,
                isset($payload['pickup_credential_token']) && $payload['pickup_credential_token'] !== ''
                    ? (string) $payload['pickup_credential_token']
                    : null,
            );
        }

        return $this->recordStaff(
            $device,
            $credential,
            $eventType,
            $recordedAt,
            $clientEventId,
            $source,
            $meta,
            $settings,
        );
    }

    /**
     * @return array{status: 'ok', credential: IdCredential}|array{status: 'error', http: int, code: string, message: string}
     */
    private function lookupCredential(string $token, int $schoolId): array
    {
        $hash = $this->credentialTokens->hash($token);
        $credential = IdCredential::query()->where('token_hash', $hash)->first();

        if ($credential === null) {
            return [
                'status' => 'error',
                'http' => 404,
                'code' => 'invalid_card',
                'message' => 'This card is not valid.',
            ];
        }

        if ((int) $credential->school_id !== $schoolId) {
            return [
                'status' => 'error',
                'http' => 403,
                'code' => 'wrong_campus',
                'message' => 'This card is not for this campus.',
            ];
        }

        if ($credential->status !== IdCredentialStatus::Active) {
            return [
                'status' => 'error',
                'http' => 410,
                'code' => 'inactive_card',
                'message' => 'Card inactive.',
            ];
        }

        return ['status' => 'ok', 'credential' => $credential];
    }

    private function resolveEventType(
        ?string $requested,
        IdCredential $credential,
        int $schoolId,
        CarbonInterface $at,
        ?int $programId,
    ): AttendanceEventType {
        if ($requested !== null && $requested !== '') {
            return AttendanceEventType::from($requested);
        }

        $scopeKey = $this->scopeKeyFor($credential, $programId);
        $day = AttendanceDay::query()
            ->where('school_id', $schoolId)
            ->where('subject_type', $credential->subject_type->value)
            ->where('subject_id', $credential->subject_id)
            ->where('programme_scope_key', $scopeKey)
            ->whereDate('attended_on', $at->toDateString())
            ->first();

        if ($day !== null && $day->open_check_in_at !== null) {
            return AttendanceEventType::CheckOut;
        }

        return AttendanceEventType::CheckIn;
    }

    private function scopeKeyFor(IdCredential $credential, ?int $programId): string
    {
        if ($credential->subject_type === IdCredentialSubjectType::StaffProfile) {
            return ProgrammeScopeKey::forStaffProfile((int) $credential->subject_id);
        }

        if ($programId !== null) {
            return ProgrammeScopeKey::forProgram($programId);
        }

        if ($credential->subject_type === IdCredentialSubjectType::StudentRecord) {
            $resolved = $this->programmeResolver->resolve(
                (int) $credential->subject_id,
                (int) $credential->school_id,
                now(),
            );

            if ($resolved['status'] === 'resolved') {
                $participation = $resolved['participation'];

                return ProgrammeScopeKey::forParticipation(
                    $participation->program_batch_id,
                    (int) $participation->program_id,
                );
            }
        }

        return 'pending';
    }

    private function isDebounced(
        IdCredential $credential,
        AttendanceEventType $eventType,
        CarbonInterface $at,
        int $schoolId,
        AttendanceSetting $settings,
    ): bool {
        $window = max(1, (int) $settings->debounce_seconds);

        return AttendanceEvent::query()
            ->where('school_id', $schoolId)
            ->where('subject_type', $credential->subject_type->value)
            ->where('subject_id', $credential->subject_id)
            ->where('event_type', $eventType)
            ->where('recorded_at', '>=', $at->copy()->subSeconds($window))
            ->where('recorded_at', '<=', $at->copy()->addSeconds($window))
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array{ok: true, status: string, data: array<string, mixed>}|array{ok: false, status: int, body: array<string, mixed>}
     */
    private function recordChild(
        ScannerDevice $device,
        IdCredential $credential,
        AttendanceEventType $eventType,
        CarbonInterface $recordedAt,
        string $clientEventId,
        ?int $programId,
        AttendanceEventSource $source,
        array $meta,
        AttendanceSetting $settings,
        ?string $pickupCredentialToken = null,
    ): array {
        $student = StudentRecord::query()->with('user')->find($credential->subject_id);

        if ($student === null) {
            return [
                'ok' => false,
                'status' => 404,
                'body' => ['message' => 'This card is not valid.', 'code' => 'invalid_card'],
            ];
        }

        $programId ??= $device->default_program_id;

        $pickupCount = AuthorisedPickup::query()
            ->where('student_record_id', $student->id)
            ->count();

        $verifiedPickup = null;

        if ($eventType === AttendanceEventType::CheckOut) {
            $pickupBlock = $this->evaluatePickupVerification(
                $settings,
                $pickupCount,
                (int) $student->id,
                $device->school->id,
                $pickupCredentialToken,
                $verifiedPickup,
            );

            if ($pickupBlock !== null) {
                return $pickupBlock;
            }
        }

        [$mode, $modeMeta] = $this->resolveAttendanceMode($settings, $programId);

        if ($modeMeta !== []) {
            $meta = array_merge($meta, $modeMeta);
        }

        if ($verifiedPickup !== null) {
            $meta['authorised_pickup_id'] = $verifiedPickup->id;
            $meta['authorised_pickup_name'] = $verifiedPickup->name;
        }

        $result = $this->recordProgramAttendance->record(
            $student,
            $device->school,
            $eventType,
            $programId,
            $recordedAt,
            $source,
            $device->user,
            null,
            $mode,
            $clientEventId,
            $credential->id,
            $meta === [] ? null : $meta,
        );

        if (isset($result['status']) && $result['status'] === 'none') {
            return [
                'ok' => false,
                'status' => 422,
                'body' => [
                    'message' => 'This child is not active in a programme.',
                    'code' => 'no_programme',
                ],
            ];
        }

        if (isset($result['status']) && $result['status'] === 'ambiguous') {
            return [
                'ok' => false,
                'status' => 409,
                'body' => [
                    'message' => 'Choose which programme this scan belongs to.',
                    'code' => 'ambiguous_programme',
                    'candidates' => $result['candidates'],
                ],
            ];
        }

        $alerts = $this->childAlerts((int) $student->id);

        if (
            $eventType === AttendanceEventType::CheckOut
            && $settings->pickup_verification === PickupVerificationMode::Warn
            && ($pickupCount === 0 || $verifiedPickup === null)
        ) {
            $alerts['pickup_warning'] = true;
        }

        return [
            'ok' => true,
            'status' => 'recorded',
            'data' => $this->successPayload(
                $credential,
                $student->user?->name ?? 'Child',
                $result['event']->event_type,
                $result['day'],
                $result['event']->program_id,
                $result['event']->programme_scope_key,
                $alerts,
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array{ok: true, status: string, data: array<string, mixed>}|array{ok: false, status: int, body: array<string, mixed>}
     */
    private function recordStaff(
        ScannerDevice $device,
        IdCredential $credential,
        AttendanceEventType $eventType,
        CarbonInterface $recordedAt,
        string $clientEventId,
        AttendanceEventSource $source,
        array $meta,
        AttendanceSetting $settings,
    ): array {
        $profile = StaffProfile::query()->with('user')->find($credential->subject_id);

        if ($profile === null) {
            return [
                'ok' => false,
                'status' => 404,
                'body' => ['message' => 'This card is not valid.', 'code' => 'invalid_card'],
            ];
        }

        $scopeKey = ProgrammeScopeKey::forStaffProfile($profile->id);

        $result = $this->engine->apply($device->school, [
            'subject_type' => IdCredentialSubjectType::StaffProfile->value,
            'subject_id' => $profile->id,
            'program' => null,
            'programme_scope_key' => $scopeKey,
            'event_type' => $eventType,
            'source' => $source,
            'recorded_at' => $recordedAt,
            'credential_id' => $credential->id,
            'client_event_id' => $clientEventId,
            'actor' => $device->user,
            'mode' => $settings->mode,
            'meta' => $meta === [] ? null : $meta,
        ]);

        return [
            'ok' => true,
            'status' => 'recorded',
            'data' => $this->successPayload(
                $credential,
                $profile->user?->name ?? 'Staff',
                $result['event']->event_type,
                $result['day'],
                null,
                $scopeKey,
                ['has_allergy_alert' => false, 'has_medical_alert' => false],
            ),
        ];
    }

    /**
     * @return array{0: AttendanceDayMode, 1: array<string, mixed>}
     */
    private function resolveAttendanceMode(AttendanceSetting $settings, ?int $programId): array
    {
        $mode = $settings->mode;

        if (
            !$settings->require_in_out_for_hourly_fees
            || $mode === AttendanceDayMode::InOut
            || $programId === null
        ) {
            return [$mode, []];
        }

        $program = Program::query()->find($programId);

        if ($program === null) {
            return [$mode, []];
        }

        $type = $program->type instanceof ProgramType ? $program->type : ProgramType::tryFrom((string) $program->type);

        if ($type !== null && $type->isDayProgrammeAttendance()) {
            return [AttendanceDayMode::InOut, ['hourly_programme_forced_in_out' => true]];
        }

        return [$mode, []];
    }

    /**
     * @return array{ok: false, status: int, body: array<string, mixed>}|null
     */
    /**
     * @param  AuthorisedPickup|null  $verifiedPickup  Set when a pickup QR is accepted.
     * @return array{ok: false, status: int, body: array<string, mixed>}|null
     */
    private function evaluatePickupVerification(
        AttendanceSetting $settings,
        int $pickupCount,
        int $studentRecordId,
        int $schoolId,
        ?string $pickupCredentialToken,
        ?AuthorisedPickup &$verifiedPickup,
    ): ?array {
        if ($settings->pickup_verification === PickupVerificationMode::Off) {
            return null;
        }

        if ($pickupCount === 0) {
            if ($settings->pickup_verification === PickupVerificationMode::Block) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'body' => [
                        'message' => 'No authorised pickup people are on file for this child.',
                        'code' => 'pickup_not_configured',
                    ],
                ];
            }

            return null;
        }

        if ($pickupCredentialToken === null || $pickupCredentialToken === '') {
            if ($settings->pickup_verification === PickupVerificationMode::Block) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'body' => [
                        'message' => 'Scan the pickup person\'s QR card to complete checkout.',
                        'code' => 'pickup_scan_required',
                    ],
                ];
            }

            return null;
        }

        $pickup = $this->resolveAuthorisedPickupCredential($pickupCredentialToken, $schoolId, $studentRecordId);

        if ($pickup === null) {
            if ($settings->pickup_verification === PickupVerificationMode::Block) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'body' => [
                        'message' => 'This pickup card is not authorised for this child.',
                        'code' => 'pickup_not_authorised',
                    ],
                ];
            }

            return null;
        }

        $verifiedPickup = $pickup;

        return null;
    }

    private function resolveAuthorisedPickupCredential(
        string $token,
        int $schoolId,
        int $studentRecordId,
    ): ?AuthorisedPickup {
        $hash = $this->credentialTokens->hash($token);
        $credential = IdCredential::query()
            ->where('token_hash', $hash)
            ->where('school_id', $schoolId)
            ->where('subject_type', IdCredentialSubjectType::AuthorisedPickup)
            ->where('status', IdCredentialStatus::Active)
            ->first();

        if ($credential === null) {
            return null;
        }

        $pickup = AuthorisedPickup::query()->find($credential->subject_id);

        if ($pickup === null || (int) $pickup->student_record_id !== $studentRecordId) {
            return null;
        }

        return $pickup;
    }

    /**
     * @param  array{has_allergy_alert: bool, has_medical_alert: bool}  $alerts
     * @return array<string, mixed>
     */
    private function successPayload(
        IdCredential $credential,
        string $displayName,
        AttendanceEventType $eventType,
        AttendanceDay $day,
        ?int $programId,
        string $scopeKey,
        array $alerts,
    ): array {
        return [
            'code' => 'recorded',
            'display_name' => $displayName,
            'subject_type' => $credential->subject_type->value,
            'card_number' => $credential->card_number,
            'event_type' => $eventType->value,
            'program_id' => $programId,
            'programme_scope_key' => $scopeKey,
            'day_status' => $day->status instanceof AttendanceDayStatus
                ? $day->status->value
                : (string) $day->status,
            'total_minutes' => $day->total_minutes,
            'alerts' => $alerts,
        ];
    }

    /**
     * @return array{has_allergy_alert: bool, has_medical_alert: bool}
     */
    private function childAlerts(int $studentRecordId): array
    {
        $enrollment = StudentRecord::query()->with('user')->find($studentRecordId);
        $learner = $enrollment?->user;

        if ($learner === null || !$this->guardianLinkConsent->has($learner, GuardianConsentKind::HealthShare)) {
            return [
                'has_allergy_alert' => false,
                'has_medical_alert' => false,
            ];
        }

        $health = StudentHealthRecord::query()
            ->where('student_record_id', $studentRecordId)
            ->first();

        $allergies = trim((string) ($health?->allergies ?? ''));
        $conditions = trim((string) ($health?->conditions ?? ''));

        return [
            'has_allergy_alert' => $allergies !== '',
            'has_medical_alert' => $conditions !== '',
        ];
    }
}
