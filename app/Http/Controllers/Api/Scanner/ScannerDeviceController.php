<?php

namespace App\Http\Controllers\Api\Scanner;

use App\Actions\Scanner\RegisterScannerDevice;
use App\Actions\Scanner\RevokeScannerDevice;
use App\Http\Controllers\Controller;
use App\Models\ScannerDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScannerDeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('scan attendance'), 403);

        $devices = ScannerDevice::query()
            ->where('school_id', current_school_id())
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get(['id', 'name', 'device_uuid', 'status', 'platform', 'app_version', 'last_seen_at', 'created_at']);

        return response()->json(['data' => $devices]);
    }

    public function store(Request $request, RegisterScannerDevice $register): JsonResponse
    {
        abort_unless($request->user()?->can('scan attendance'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'device_uuid' => ['required', 'string', 'max:80'],
            'platform' => ['nullable', 'string', 'max:20'],
            'app_version' => ['nullable', 'string', 'max:40'],
            'default_program_id' => ['nullable', 'integer', 'exists:programs,id'],
        ]);

        $result = $register->register(
            current_school(),
            $request->user(),
            $validated,
            $request->user(),
        );

        return response()->json([
            'data' => [
                'id' => $result['device']->id,
                'name' => $result['device']->name,
                'device_uuid' => $result['device']->device_uuid,
                'token' => $result['token'],
                'message' => 'Store this token now. It will not be shown again.',
            ],
        ], 201);
    }

    public function destroy(Request $request, ScannerDevice $scannerDevice, RevokeScannerDevice $revoke): JsonResponse
    {
        abort_unless($scannerDevice->school_id === current_school_id(), 404);

        $user = $request->user();
        $owns = (int) $scannerDevice->user_id === (int) $user->id;
        abort_unless(
            ($owns && $user->can('scan attendance')) || $user->can('manage attendance settings'),
            403,
        );

        $revoke->revoke($scannerDevice, $user);

        return response()->json(['message' => 'Scanner revoked.']);
    }
}
