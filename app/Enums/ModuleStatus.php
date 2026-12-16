<?php

namespace App\Enums;

/**
 * How a registry module behaves when offerings are resolved.
 */
enum ModuleStatus: string
{
    /**
     * Always considered for the campus when offering and condition checks pass.
     */
    case Core = 'core';

    /**
     * Available when offerings match; modules with no offering requirement stay
     * off until an explicit enable setting exists (e.g. syllabi post-pilot).
     */
    case Optional = 'optional';

    /**
     * Hidden for every tenant. Support override may reveal them later.
     */
    case DeprecatedHidden = 'deprecated_hidden';
}
