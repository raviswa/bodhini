<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\PatchChildHealthDetails;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentHealthRecord;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParentChildHealthController extends Controller
{
    public function show(Request $request, StudentRecord $studentRecord, GuardianChildAccess $access): JsonResponse
    {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $record = StudentHealthRecord::query()
            ->where('student_record_id', $studentRecord->id)
            ->first();

        return response()->json(['data' => $this->payload($studentRecord, $record)]);
    }

    public function update(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        PatchChildHealthDetails $patchHealth,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'blood_group' => ['sometimes', 'nullable', 'string', 'max:10'],
            'conditions' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'allergies' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'medications' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'dietary_needs' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'notes' => ['prohibited'],
            'name' => ['prohibited'],
            'birthday' => ['prohibited'],
        ]);

        try {
            $record = $patchHealth->patch($request->user(), $studentRecord, $validated);
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json(['data' => $this->payload($studentRecord, $record)]);
    }

    /**
     * Guardian-safe fields only; staff notes are never returned.
     *
     * @return array<string, mixed>
     */
    private function payload(StudentRecord $studentRecord, ?StudentHealthRecord $record): array
    {
        return [
            'enrollment_id' => $studentRecord->id,
            'blood_group' => $record?->blood_group,
            'conditions' => $record?->conditions,
            'allergies' => $record?->allergies,
            'medications' => $record?->medications,
            'dietary_needs' => $record?->dietary_needs,
            'emergency_contact_name' => $record?->emergency_contact_name,
            'emergency_contact_phone' => $record?->emergency_contact_phone,
            'emergency_contact_relationship' => $record?->emergency_contact_relationship,
        ];
    }
}
