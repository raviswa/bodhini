<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\Admissions\RecordParentReferral;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Let a guardian refer a friend to one of the campuses their child attends.
 */
class ParentReferralController extends Controller
{
    public function store(Request $request, GuardianChildAccess $access, RecordParentReferral $recordReferral): JsonResponse
    {
        $validated = $request->validate([
            'enrollment_id' => ['nullable', 'integer', 'required_without:school_id'],
            'school_id' => ['nullable', 'integer', 'required_without:enrollment_id'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'child_name' => ['nullable', 'string', 'max:150'],
        ]);

        $guardian = $request->user();
        $enrollments = $access->enrollments($guardian);

        $enrollment = isset($validated['enrollment_id'])
            ? $enrollments->firstWhere('id', (int) $validated['enrollment_id'])
            : $enrollments->firstWhere('school_id', (int) $validated['school_id']);

        abort_if($enrollment === null, 404);

        $school = School::query()->findOrFail($enrollment->school_id);

        try {
            $enquiry = $recordReferral->record($guardian, $school, [
                'contact_name' => $validated['contact_name'],
                'contact_phone' => $validated['contact_phone'],
                'child_name' => $validated['child_name'] ?? null,
            ]);
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'data' => [
                'enquiry_id' => $enquiry->id,
                'school_id' => $school->id,
                'already_open' => !$enquiry->wasRecentlyCreated,
            ],
        ], $enquiry->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}
