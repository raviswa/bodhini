<?php

namespace App\Http\Controllers\Api\Scanner;

use App\Enums\AttendanceEventSource;
use App\Http\Controllers\Controller;
use App\Models\OfflineScanBatch;
use App\Models\ScannerDevice;
use App\Services\Scanner\ProcessScannerScan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ScannerSyncController extends Controller
{
    public function store(Request $request, ProcessScannerScan $process): JsonResponse
    {
        /** @var ScannerDevice $device */
        $device = $request->attributes->get('scanner_device');

        $validated = $request->validate([
            'scans' => ['required', 'array', 'min:1', 'max:500'],
            'scans.*.credential_token' => ['required', 'string'],
            'scans.*.recorded_at' => ['required', 'date'],
            'scans.*.client_event_id' => ['required', 'uuid'],
            'scans.*.program_id' => ['nullable', 'integer'],
            'scans.*.event_type' => ['nullable', 'in:check_in,check_out,mark_present,mark_absent,mark_late'],
            'scans.*.pickup_credential_token' => ['nullable', 'string'],
        ]);

        /** @var Collection<int, array<string, mixed>> $ordered */
        $ordered = collect($validated['scans'])
            ->sortBy(fn (array $scan): string => $scan['recorded_at'].'|'.$scan['client_event_id'])
            ->values();

        $results = [];

        foreach ($ordered as $scan) {
            $results[] = $process->handle($device, $scan, AttendanceEventSource::OfflineSync);
        }

        $batch = OfflineScanBatch::query()->create([
            'scanner_device_id' => $device->id,
            'uploaded_at' => now(),
            'event_count' => count($results),
            'status' => 'applied',
            'meta' => [
                'ok_count' => collect($results)->where('ok', true)->count(),
                'error_count' => collect($results)->where('ok', false)->count(),
            ],
        ]);

        return response()->json([
            'batch_id' => $batch->id,
            'event_count' => $batch->event_count,
            'results' => array_map(function (array $result): array {
                if ($result['ok']) {
                    return ['ok' => true, 'status' => $result['status'], 'data' => $result['data']];
                }

                return ['ok' => false, 'status' => $result['status'], 'error' => $result['body']];
            }, $results),
        ]);
    }
}
