<?php

namespace App\Actions\Scanner;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\ScannerDeviceStatus;
use App\Models\ScannerDevice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Revoke a scanner device so its Bearer token stops working.
 */
class RevokeScannerDevice
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function revoke(ScannerDevice $device, ?User $actor = null): ScannerDevice
    {
        $actor ??= auth()->user();

        if ($device->status === ScannerDeviceStatus::Revoked) {
            throw new InvalidArgumentException('This scanner is already revoked.');
        }

        return DB::transaction(function () use ($device, $actor): ScannerDevice {
            $device->update([
                'status' => ScannerDeviceStatus::Revoked,
                'revoked_at' => now(),
                // Rotate hash so the old plaintext cannot be reused even if status were flipped.
                'api_token_hash' => hash('sha256', 'revoked-'.uniqid('', true)),
            ]);

            $this->recordAuditEvent->record(
                AuditAction::ScannerDeviceRevoked,
                $device,
                [
                    'device_uuid' => $device->device_uuid,
                    'name' => $device->name,
                ],
                $actor,
                $device->school,
            );

            return $device->refresh();
        });
    }
}
