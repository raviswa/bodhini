<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Actions\ParentApi\RecordParentTalkRequest;
use App\Exceptions\InvalidValueException;
use App\Http\Controllers\Controller;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ParentChildTalkController extends Controller
{
    public function store(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
        RecordParentTalkRequest $recordTalk,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $handoff = $recordTalk->record(
                $request->user(),
                $studentRecord,
                $validated['reason'] ?? null,
            );
        } catch (InvalidValueException $exception) {
            return response()->json(['message' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'id' => $handoff->id,
            'status' => $handoff->status->value,
        ], Response::HTTP_CREATED);
    }
}
