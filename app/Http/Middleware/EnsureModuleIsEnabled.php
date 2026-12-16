<?php

namespace App\Http\Middleware;

use App\Enums\PlatformPermission;
use App\Services\Authorization\SystemPermissionScope;
use App\Services\Modules\ModuleRegistry;
use App\Services\Modules\ModuleSupportOverride;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Close routes for a module the campus offerings (or status) have turned off.
 *
 * Returns 404, not 403, so disabled modules do not hint that they exist.
 * Platform support may pass with an audited session override.
 */
class EnsureModuleIsEnabled
{
    public function __construct(
        private ModuleRegistry $modules,
        private ModuleSupportOverride $supportOverride,
        private SystemPermissionScope $systemPermissionScope,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $school = current_school();
        abort_if($school === null, 404);
        abort_unless($this->modules->has($module), 404);

        $actor = $request->user();
        $useOverride = $this->supportOverride->isActive()
            && $actor !== null
            && $this->systemPermissionScope->allows($actor, PlatformPermission::ManagePlatform);

        abort_unless($this->modules->enabled($module, $school, $useOverride), 404);

        return $next($request);
    }
}
