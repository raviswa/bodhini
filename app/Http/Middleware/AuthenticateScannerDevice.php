<?php

namespace App\Http\Middleware;

use App\Enums\ScannerDeviceStatus;
use App\Models\ScannerDevice;
use App\Services\Scanner\ScannerDeviceToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticate `/api/scanner/v1` requests with a device Bearer token.
 */
class AuthenticateScannerDevice
{
    public function __construct(private ScannerDeviceToken $tokens) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if ($bearer === null || $bearer === '') {
            return response()->json(['message' => 'Device token required.'], 401);
        }

        $device = ScannerDevice::query()
            ->with(['school', 'user'])
            ->where('api_token_hash', $this->tokens->hash($bearer))
            ->where('status', ScannerDeviceStatus::Active)
            ->first();

        if ($device === null) {
            return response()->json(['message' => 'Device token invalid or revoked.'], 401);
        }

        $device->forceFill(['last_seen_at' => now()])->save();

        $request->attributes->set('scanner_device', $device);

        if ($device->school !== null) {
            school_context()->set($device->school, remember: false);
        }

        return $next($request);
    }
}
