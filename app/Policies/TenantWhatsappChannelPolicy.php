<?php

namespace App\Policies;

use App\Enums\OrganizationPermission;
use App\Models\TenantWhatsappChannel;
use App\Models\User;
use App\Services\Authorization\OrganizationPermissionScope;

class TenantWhatsappChannelPolicy
{
    public function __construct(private OrganizationPermissionScope $organizationPermissionScope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('read whatsapp channels');
    }

    public function view(User $user, TenantWhatsappChannel $channel): bool
    {
        return $user->can('read whatsapp channels')
            && $this->belongsToAccessibleOrganization($user, $channel);
    }

    public function connect(User $user, TenantWhatsappChannel $channel): bool
    {
        return $user->can('whatsapp connect')
            && $this->organizationPermissionScope->allows(
                $user,
                $channel->organization,
                OrganizationPermission::Manage,
            );
    }

    public function disconnect(User $user, TenantWhatsappChannel $channel): bool
    {
        return $user->can('whatsapp disconnect')
            && $this->organizationPermissionScope->allows(
                $user,
                $channel->organization,
                OrganizationPermission::Manage,
            );
    }

    public function manageSettings(User $user, TenantWhatsappChannel $channel): bool
    {
        if (!$user->can('manage whatsapp settings')) {
            return false;
        }

        if ($this->organizationPermissionScope->allows(
            $user,
            $channel->organization,
            OrganizationPermission::Manage,
        )) {
            return true;
        }

        return $channel->school_id !== null
            && (int) $channel->school_id === current_school_id()
            && $this->belongsToAccessibleOrganization($user, $channel);
    }

    public function manageTemplates(User $user, TenantWhatsappChannel $channel): bool
    {
        if (!$user->can('manage whatsapp templates')) {
            return false;
        }

        return $this->manageSettings($user, $channel);
    }

    public function sendBroadcasts(User $user, TenantWhatsappChannel $channel): bool
    {
        if (!$user->can('send whatsapp broadcasts')) {
            return false;
        }

        return $this->manageSettings($user, $channel);
    }

    private function belongsToAccessibleOrganization(User $user, TenantWhatsappChannel $channel): bool
    {
        if (current_school_id() !== null) {
            $school = current_school();

            return $school !== null
                && (int) $school->organization_id === (int) $channel->organization_id;
        }

        return $this->organizationPermissionScope->allows(
            $user,
            $channel->organization,
            OrganizationPermission::Read,
        );
    }
}
