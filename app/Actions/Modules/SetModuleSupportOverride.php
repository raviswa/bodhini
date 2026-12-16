<?php

namespace App\Actions\Modules;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Enums\PlatformPermission;
use App\Models\User;
use App\Services\Authorization\SystemPermissionScope;
use App\Services\Modules\ModuleSupportOverride;
use InvalidArgumentException;

/**
 * Turn the platform support module override on or off for this session.
 */
class SetModuleSupportOverride
{
    public function __construct(
        private ModuleSupportOverride $override,
        private SystemPermissionScope $systemPermissionScope,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    public function set(bool $active, ?User $actor = null): void
    {
        $actor ??= auth()->user();

        if ($actor === null || !$this->systemPermissionScope->allows($actor, PlatformPermission::ManagePlatform)) {
            throw new InvalidArgumentException('Only platform support can override module visibility.');
        }

        if ($active === $this->override->isActive()) {
            return;
        }

        if ($active) {
            $this->override->activate();
        } else {
            $this->override->deactivate();
        }

        $this->recordAuditEvent->record(
            AuditAction::ModuleSupportOverrideChanged,
            null,
            [
                'active' => $active,
                'school_id' => current_school_id(),
            ],
            $actor,
        );
    }
}
