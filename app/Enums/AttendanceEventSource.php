<?php

namespace App\Enums;

enum AttendanceEventSource: string
{
    case Qr = 'qr';
    case Manual = 'manual';
    case SystemCutoff = 'system_cutoff';
    case OfflineSync = 'offline_sync';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR scan',
            self::Manual => 'Manual',
            self::SystemCutoff => 'System cutoff',
            self::OfflineSync => 'Offline sync',
        };
    }
}
