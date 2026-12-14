<?php

namespace App\Http\Controllers\Api\Scanner;

use App\Enums\AttendanceEventSource;
use App\Http\Controllers\Controller;
use App\Models\ScannerDevice;
use App\Services\Scanner\ProcessScannerScan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScannerScanController extends Controller
{
    public function store(Request $request, ProcessScannerScan $process): JsonResponse
    {
        /** @var ScannerDevice $device */
        $device = $request->attributes->get('scanner_device');

        $validated = $request->validate([
            'credential_token' => ['required', 'string'],
            'recorded_at' => ['nullable', 'date'],
            'client_event_id' => ['nullable', 'uuid'],
            'program_id' => ['nullable', 'integer'],
            'event_type' => ['nullable', 'in:check_in,check_out,mark_present,mark_absent,mark_late'],
            'pickup_credential_token' => ['nullable', 'string'],
        ]);

        $result = $process->handle($device, $validated, AttendanceEventSource::Qr);

        if (!$result['ok']) {
            return response()->json($result['body'], $result['status']);
        }

        return response()->json($result['data']);
    }
}
