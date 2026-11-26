<?php

namespace App\Http\Middleware;

use App\Enums\PlatformPermission;
use App\Models\Organization;
use App\Models\User;
use App\Services\Authorization\SystemPermissionScope;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Close a customer organization that is past due or suspended.
 *
 * The platform administrator is never stopped. Sign-in and invitation links stay open.
 */
class EnsureTenantIsOperable
{
    public function __construct(private SystemPermissionScope $systemPermissionScope) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $this->passes($request, $user)) {
            return $next($request);
        }

        $organization = $this->blockingOrganization($request, $user);

        if ($organization === null) {
            return $next($request);
        }

        return redirect()->route('tenant.locked', ['organization' => $organization->id]);
    }

    private function passes(Request $request, User $user): bool
    {
        if ($request->routeIs(
            'tenant.locked',
            'tenant.locked.continue',
            'login',
            'logout',
            'invitations.*',
            'password.*',
            'two-factor.*',
            'install.*',
            'locations.*',
            'health',
        )) {
            return true;
        }

        return $this->systemPermissionScope->allows($user, PlatformPermission::AccessAllOrganizations);
    }

    private function blockingOrganization(Request $request, User $user): ?Organization
    {
        $school = school_context()->school();
        $activeOrganization = $school?->organization;

        if ($activeOrganization !== null && !$activeOrganization->isOperable()) {
            return $activeOrganization;
        }

        $routeOrganization = $request->route('organization');

        if ($routeOrganization instanceof Organization && !$routeOrganization->isOperable() && $this->belongsTo($user, $routeOrganization)) {
            return $routeOrganization;
        }

        if ($activeOrganization?->isOperable()) {
            return null;
        }

        $organizations = $this->organizationsFor($user);

        if ($organizations->isEmpty() || $organizations->contains(fn (Organization $organization): bool => $organization->isOperable())) {
            return null;
        }

        return $organizations->first();
    }

    /**
     * @return Collection<int, Organization>
     */
    private function organizationsFor(User $user): Collection
    {
        $fromSchools = $user->schools()->with('organization')->get()
            ->map(fn ($school): ?Organization => $school->organization)
            ->filter();
        $fromMemberships = $user->organizations()->get();

        return $fromSchools->concat($fromMemberships)->unique('id')->values();
    }

    private function belongsTo(User $user, Organization $organization): bool
    {
        return $this->organizationsFor($user)->contains(fn (Organization $candidate): bool => $candidate->id === $organization->id);
    }
}
