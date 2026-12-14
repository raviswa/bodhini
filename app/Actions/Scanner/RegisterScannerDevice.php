<?php

namespace App\Actions\Scanner;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\ScannerDeviceStatus;
use App\Models\ScannerDevice;
use App\Models\School;
use App\Models\User;
use App\Services\Scanner\ScannerDeviceToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Register a staff scanner device and return the plaintext API token once.
 */
class RegisterScannerDevice
{
    public function __construct(
        private ScannerDeviceToken $tokens,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     device_uuid: string,
     *     platform?: ?string,
     *     app_version?: ?string,
     *     default_program_id?: ?int,
     * }  $data
     * @return array{device: ScannerDevice, token: string}
     */
    public function register(School $school, User $owner, array $data, ?User $actor = null): array
    {
        $actor ??= $owner;
        $organizationId = $school->organization_id;

        if ($organizationId === null) {
            throw ValidationException::withMessages([
                'school' => 'This campus must belong to an organization before scanners can register.',
            ]);
        }

        $existing = ScannerDevice::query()
            ->where('school_id', $school->id)
            ->where('device_uuid', $data['device_uuid'])
            ->where('status', ScannerDeviceStatus::Active)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'device_uuid' => 'An active scanner is already registered with this device id. Revoke it first.',
            ]);
        }

        return DB::transaction(function () use ($school, $owner, $data, $actor, $organizationId): array {
            $pair = $this->tokens->generate();

            $device = ScannerDevice::query()->create([
                'organization_id' => $organizationId,
                'school_id' => $school->id,
                'name' => $data['name'],
                'device_uuid' => $data['device_uuid'],
                'user_id' => $owner->id,
                'api_token_hash' => $pair['hash'],
                'status' => ScannerDeviceStatus::Active,
                'registered_by' => $actor->id,
                'default_program_id' => $data['default_program_id'] ?? null,
                'platform' => $data['platform'] ?? null,
                'app_version' => $data['app_version'] ?? null,
            ]);

            $this->recordAuditEvent->record(
                AuditAction::ScannerDeviceRegistered,
                $device,
                [
                    'device_uuid' => $device->device_uuid,
                    'name' => $device->name,
                ],
                $actor,
                $school,
            );

            return [
                'device' => $device,
                'token' => $pair['token'],
            ];
        });
    }
}
