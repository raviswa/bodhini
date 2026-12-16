<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\StudentRecord;
use App\Services\ParentApi\GuardianChildAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentChildAnnouncementsController extends Controller
{
    public function __invoke(
        Request $request,
        StudentRecord $studentRecord,
        GuardianChildAccess $access,
    ): JsonResponse {
        abort_unless($access->guardianCanViewEnrollment($request->user(), $studentRecord), 404);

        $notices = Notice::query()
            ->where('school_id', $studentRecord->school_id)
            ->published()
            ->orderByDesc('start_date')
            ->limit(20)
            ->get(['id', 'title', 'content', 'start_date', 'stop_date']);

        return response()->json([
            'enrollment_id' => $studentRecord->id,
            'data' => $notices->map(fn (Notice $notice): array => [
                'id' => $notice->id,
                'title' => $notice->title,
                'body' => strip_tags((string) $notice->content),
                'starts_on' => optional($notice->start_date)->toDateString(),
                'ends_on' => optional($notice->stop_date)->toDateString(),
            ])->all(),
        ]);
    }
}
