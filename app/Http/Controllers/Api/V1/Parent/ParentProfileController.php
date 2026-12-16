<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\ProgramParticipation;
use App\Services\ParentApi\GuardianChildAccess;
use App\Services\ParentApi\ParentMenuCapabilities;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentProfileController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'name' => $user->name,
            'phone' => $user->phone,
        ]);
    }

    public function children(
        Request $request,
        GuardianChildAccess $access,
        ParentMenuCapabilities $menuCapabilities,
    ): JsonResponse {
        $children = $access->enrollments($request->user())->map(function ($enrollment) use ($menuCapabilities): array {
            $types = ProgramParticipation::query()
                ->where('student_record_id', $enrollment->id)
                ->with('program:id,type')
                ->get()
                ->map(fn ($participation) => $participation->program?->type?->value)
                ->filter()
                ->unique()
                ->values()
                ->all();

            return [
                'enrollment_id' => $enrollment->id,
                'child_public_id' => $enrollment->public_id,
                'child_name' => $enrollment->user->name,
                'campus_name' => $enrollment->school->name,
                'programme_types' => $types,
                'menu_capabilities' => $menuCapabilities->forEnrollment($enrollment, $types),
            ];
        });

        return response()->json(['data' => $children]);
    }
}
