<?php

namespace App\Services\Modules;

/**
 * Session flag that lets platform support see modules the campus offerings hide.
 */
class ModuleSupportOverride
{
    public const SESSION_KEY = 'modules.support_override';

    public function isActive(): bool
    {
        return (bool) session(self::SESSION_KEY, false);
    }

    public function activate(): void
    {
        session([self::SESSION_KEY => true]);
    }

    public function deactivate(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
