<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tell a locked organization why it cannot use Bodhini.
 */
class TenantLockController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $organization = $this->organizationFrom($request, $user);

        abort_if($organization === null || $organization->isOperable() || !$this->belongsTo($user, $organization), 404);

        $schools = $user->schools()->with('organization')->get()
            ->filter(fn (School $school): bool => $school->organization?->isOperable() ?? false)
            ->values();

        return view('pages.tenant.locked', [
            'organization' => $organization,
            'schools' => $schools,
        ]);
    }

    public function continueAt(Request $request): RedirectResponse
    {
        $schoolId = (int) $request->validate([
            'school_id' => ['required', 'integer'],
        ])['school_id'];

        $school = School::query()->with('organization')->findOrFail($schoolId);

        abort_unless($request->user()->belongsToSchool($school), 403);
        abort_unless($school->organization?->isOperable() ?? false, 403);

        school_context()->set($school);

        return redirect()->route('dashboard');
    }

    private function organizationFrom(Request $request, User $user): ?Organization
    {
        $organization = Organization::query()->find($request->integer('organization'));

        if ($organization instanceof Organization) {
            return $organization;
        }

        return school_context()->school()?->organization
            ?? $user->organizations()->first();
    }

    private function belongsTo(User $user, Organization $organization): bool
    {
        if ($user->organizations()->whereKey($organization->id)->exists()) {
            return true;
        }

        return $user->schools()->where('schools.organization_id', $organization->id)->exists();
    }
}
