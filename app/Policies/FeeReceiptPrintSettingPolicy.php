<?php

namespace App\Policies;

use App\Models\FeeReceiptPrintSetting;
use App\Models\User;

class FeeReceiptPrintSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage programme fee template');
    }

    public function create(User $user): bool
    {
        return $user->can('manage programme fee template');
    }

    public function update(User $user, FeeReceiptPrintSetting $setting): bool
    {
        return $user->can('manage programme fee template') && $setting->school_id === current_school_id();
    }
}
