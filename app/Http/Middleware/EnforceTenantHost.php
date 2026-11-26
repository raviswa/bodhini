<?php

namespace App\Http\Middleware;

use App\Enums\PlatformPermission;
use App\Services\Authorization\SystemPermissionScope;
use App\Services\School\DomainContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When host enforcement is on, keep platform and tenant traffic on the right host.
 */
class EnforceTenantHost
{
    public function __construct(
        private DomainContext $domainContext,
        private SystemPermissionScope $systemPermissionScope,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('tenancy.enforce_hosts') || $request->routeIs('install.*')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($this->domainContext->isPlatformHost()) {
            return $next($request);
        }

        $hostOrganization = $this->domainContext->organization();

        if ($hostOrganization === null) {
            return $next($request);
        }

        if ($this->systemPermissionScope->allows($user, PlatformPermission::AccessAllOrganizations)) {
            return $next($request);
        }

        $workingOrganizationId = current_organization_id();

        if ($workingOrganizationId !== null && $workingOrganizationId !== $hostOrganization->id) {
            abort(403, 'This address belongs to another organization.');
        }

        return $next($request);
    }
}
